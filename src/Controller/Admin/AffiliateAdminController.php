<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Affiliate\AffiliateLinkGenerator;
use App\Affiliate\AffiliateAdapterRegistry;
use App\Affiliate\Catalog\PartnerCatalog;
use App\Affiliate\PartnerStatus;
use App\Affiliate\PartnerStatusService;
use App\Affiliate\Security\CredentialVault;
use App\Controller\AbstractController;
use App\Entity\AffiliateOffer;
use App\Entity\AffiliatePartner;
use App\Exception\AffiliateApiException;
use App\Exception\InvalidPartnerStatusTransitionException;
use App\Exception\UnsafeAffiliateRedirectException;
use App\Exception\UnsupportedLinkModeException;
use App\Repository\AffiliateAuditLogRepository;
use App\Repository\AffiliateClickRepository;
use App\Repository\AffiliateOfferRepository;
use App\Repository\AffiliatePartnerRepository;
use App\Repository\DestinationRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Admin area for affiliate partners and offers. Registration, contract
 * acceptance and approval happen at the partner itself; this UI only guides
 * the operator, stores configuration securely and enforces the lifecycle.
 */
#[Route('/admin/affiliate')]
final class AffiliateAdminController extends AbstractController
{
    private const OFFER_CATEGORIES = [
        'Unterkunft' => AffiliateOffer::CATEGORY_ACCOMMODATION,
        'Flug' => AffiliateOffer::CATEGORY_FLIGHT,
        'Bahn' => AffiliateOffer::CATEGORY_RAIL,
        'Mietwagen' => AffiliateOffer::CATEGORY_CAR_RENTAL,
        'Transfer' => AffiliateOffer::CATEGORY_TRANSFER,
        'Tour / Aktivitaet' => AffiliateOffer::CATEGORY_TOUR,
        'Versicherung' => AffiliateOffer::CATEGORY_INSURANCE,
        'Sonstiges' => AffiliateOffer::CATEGORY_OTHER,
    ];

    public function __construct(
        private readonly AffiliatePartnerRepository $partnerRepository,
        private readonly AffiliateOfferRepository $offerRepository,
        private readonly AffiliateClickRepository $clickRepository,
        private readonly AffiliateAuditLogRepository $auditLogRepository,
        private readonly PartnerCatalog $catalog,
        private readonly PartnerStatusService $statusService,
        private readonly CredentialVault $credentialVault,
        private readonly AffiliateLinkGenerator $linkGenerator,
        private readonly AffiliateAdapterRegistry $adapterRegistry,
        private readonly DestinationRepository $destinationRepository,
    ) {
    }

    #[Route('', name: 'app_admin_affiliate_index', methods: ['GET'])]
    public function index(): Response
    {
        $partners = $this->partnerRepository->findAllOrdered();
        $stats = [];

        foreach ($partners as $partner) {
            $stats[$partner->getId()] = [
                'offers' => $this->offerRepository->count(['partner' => $partner, 'active' => true]),
                'clicks30d' => $this->clickRepository->countForPartner(
                    (int) $partner->getId(),
                    new \DateTimeImmutable('now - 30 days', new \DateTimeZone('UTC')),
                ),
            ];
        }

        return $this->render('admin/affiliate/index.html.twig', [
            'partners' => $partners,
            'stats' => $stats,
            'catalog' => $this->catalog,
        ]);
    }

    #[Route('/partner/new', name: 'app_admin_affiliate_partner_new', methods: ['GET', 'POST'])]
    public function newPartner(Request $request): Response
    {
        $errors = [];
        $data = [
            'catalogKey' => (string) $request->request->get('catalogKey', ''),
            'name' => trim((string) $request->request->get('name', '')),
            'allowedHosts' => trim((string) $request->request->get('allowedHosts', '')),
        ];

        if ($request->isMethod('POST')) {
            $this->assertCsrfTokenValid('affiliate_partner_new', (string) $request->request->get('_token', ''));

            $entry = $data['catalogKey'] !== '' ? $this->catalog->find($data['catalogKey']) : null;

            $name = $data['name'];
            if ($name === '' && $entry !== null) {
                $name = $entry->label;
            }

            $hosts = array_values(array_filter(array_map('trim', explode(',', $data['allowedHosts']))));

            if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
                $errors[] = 'Partnername ist erforderlich (2-100 Zeichen).';
            }

            $hosts = array_map(
                static fn (string $host): string => AffiliatePartner::normalizeHost($host),
                $hosts,
            );
            $hosts = array_values(array_unique(array_filter($hosts, static fn (string $h): bool => $h !== '')));

            if ($hosts === []) {
                $errors[] = 'Mindestens ein erlaubter HTTPS-Zielhost ist erforderlich.';
            }

            if ($errors === []) {
                $partner = new AffiliatePartner($name, $hosts);
                if ($entry !== null) {
                    $partner->setCatalogKey($entry->key);
                    $partner->setNetwork($entry->network);
                    $partner->setRegistrationUrl($entry->registrationUrl);
                    $partner->setLinkMode($entry->linkModes[0] ?? AffiliatePartner::LINK_MODE_MANUAL);
                } else {
                    $partner->setLinkMode(AffiliatePartner::LINK_MODE_MANUAL);
                }

                if ($entry === null || !$entry->requiresCredentials()) {
                    $partner->setCredentialsConfigured(true);
                }

                $this->partnerRepository->save($partner);
                $this->auditLogRepository->logPartnerAction($partner, 'partner_created', ['catalog_key' => $partner->getCatalogKey()], $this->getUser()?->getUserIdentifier());

                return $this->redirectToRoute('app_admin_affiliate_partner_show', ['id' => $partner->getId()]);
            }
        }

        return $this->render('admin/affiliate/partner_new.html.twig', [
            'catalog' => $this->catalog,
            'data' => $data,
            'errors' => $errors,
        ]);
    }

    #[Route('/partner/{id}', name: 'app_admin_affiliate_partner_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function showPartner(int $id): Response
    {
        $partner = $this->partnerRepository->find($id);
        if (!$partner instanceof AffiliatePartner) {
            throw new NotFoundHttpException('Partner nicht gefunden.');
        }

        $entry = $partner->getCatalogKey() !== null ? $this->catalog->find($partner->getCatalogKey()) : null;

        return $this->render('admin/affiliate/partner_show.html.twig', [
            'partner' => $partner,
            'entry' => $entry,
            'secretFields' => $this->maskedSecrets($partner),
            'settings' => $partner->getSettings(),
            'auditLog' => $this->auditLogRepository->findForPartner($partner),
            'offers' => $this->offerRepository->findBy(['partner' => $partner], ['id' => 'DESC']),
            'clicks30d' => $this->clickRepository->countForPartner($id, new \DateTimeImmutable('now - 30 days', new \DateTimeZone('UTC'))),
            'clicksTotal' => $this->clickRepository->countForPartner($id),
            'transitions' => $partner->getStatus()->allowedTransitions(),
        ]);
    }

    #[Route('/partner/{id}/credentials', name: 'app_admin_affiliate_partner_credentials', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function storeCredentials(int $id, Request $request): Response
    {
        $partner = $this->partnerRepository->find($id);
        if (!$partner instanceof AffiliatePartner) {
            throw new NotFoundHttpException('Partner nicht gefunden.');
        }

        $this->assertCsrfTokenValid('affiliate_credentials', (string) $request->request->get('_token', ''));

        /** @var array<string, string> $submitted */
        $submitted = [];
        foreach ($request->request->all() as $key => $value) {
            if (str_starts_with((string) $key, 'cred_') && is_string($value)) {
                $submitted[substr((string) $key, strlen('cred_'))] = $value;
            }
        }

        $errors = $this->credentialVault->store($partner, $submitted);

        $this->partnerRepository->save($partner);

        if ($errors !== []) {
            $this->addFlash('warning', implode(' ', array_slice($errors, 0, 5)));

            return $this->redirectToRoute('app_admin_affiliate_partner_show', ['id' => $id]);
        }

        $this->auditLogRepository->logPartnerAction(
            $partner,
            'credentials_saved',
            ['fields' => array_keys($submitted)],
            $this->getUser()?->getUserIdentifier(),
        );

        if ($partner->getStatus() === PartnerStatus::Approved) {
            $this->transition($partner, PartnerStatus::CredentialsMissing, null);
        }

        if ($partner->getStatus() === PartnerStatus::CredentialsMissing) {
            $this->transition($partner, PartnerStatus::Configured, null);
        }

        $this->addFlash('success', 'Konfiguration gespeichert. Geheimnisse wurden verschluesselt.');

        return $this->redirectToRoute('app_admin_affiliate_partner_show', ['id' => $id]);
    }

    #[Route('/partner/{id}/status', name: 'app_admin_affiliate_partner_status', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function changeStatus(int $id, Request $request): Response
    {
        $partner = $this->partnerRepository->find($id);
        if (!$partner instanceof AffiliatePartner) {
            throw new NotFoundHttpException('Partner nicht gefunden.');
        }

        $this->assertCsrfTokenValid('affiliate_status', (string) $request->request->get('_token', ''));

        $target = PartnerStatus::tryFrom((string) $request->request->get('status', ''));
        if ($target === null) {
            throw new NotFoundHttpException('Unbekannter Status.');
        }

        $this->transition($partner, $target, trim((string) $request->request->get('reason', '')) ?: null);

        $this->addFlash('success', sprintf('Status auf "%s" geaendert.', $target->value));

        return $this->redirectToRoute('app_admin_affiliate_partner_show', ['id' => $id]);
    }

    #[Route('/partner/{id}/test-connection', name: 'app_admin_affiliate_partner_test_connection', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function testConnection(int $id, Request $request): Response
    {
        $partner = $this->partnerRepository->find($id);
        if (!$partner instanceof AffiliatePartner) {
            throw new NotFoundHttpException('Partner nicht gefunden.');
        }

        $this->assertCsrfTokenValid('affiliate_test_connection', (string) $request->request->get('_token', ''));

        $adapter = $this->adapterRegistry->find($partner->getNetwork());
        $tester = $adapter?->connectionTester();

        if ($tester === null) {
            $result = \App\Affiliate\ValueObject\ConnectionTestResult::unavailable();
        } else {
            $result = $tester->test($this->credentialVault->load($partner));
        }

        $partner->setLastCheckedAt(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        $this->partnerRepository->save($partner);

        $this->auditLogRepository->logPartnerAction(
            $partner,
            'connection_test',
            ['success' => $result->success, 'message' => $result->message],
            $this->getUser()?->getUserIdentifier(),
        );

        if ($result->success) {
            $this->addFlash('success', $result->message);
        } else {
            $this->addFlash('warning', $result->message);
        }

        return $this->redirectToRoute('app_admin_affiliate_partner_show', ['id' => $id]);
    }

    #[Route('/partner/{id}/test-link', name: 'app_admin_affiliate_partner_test_link', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function generateTestLink(int $id, Request $request): Response
    {
        $partner = $this->partnerRepository->find($id);
        if (!$partner instanceof AffiliatePartner) {
            throw new NotFoundHttpException('Partner nicht gefunden.');
        }

        $this->assertCsrfTokenValid('affiliate_test_link', (string) $request->request->get('_token', ''));

        if ($partner->getLinkMode() === AffiliatePartner::LINK_MODE_MANUAL) {
            $manualUrl = trim((string) $request->request->get('manualTestUrl', ''));
            try {
                $partner->setTestAffiliateUrl($manualUrl === '' ? null : $this->validateManualAffiliateUrl($partner, $manualUrl));
            } catch (UnsafeAffiliateRedirectException $e) {
                $this->addFlash('warning', $e->getMessage());

                return $this->redirectToRoute('app_admin_affiliate_partner_show', ['id' => $id]);
            }
            $partner->setTestGeneratedAt($manualUrl === '' ? null : new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
            $partner->setTestConfirmedAt(null);
            $this->partnerRepository->save($partner);
            $this->auditLogRepository->logPartnerAction($partner, 'test_link_stored_manually', null, $this->getUser()?->getUserIdentifier());

            $this->addFlash('success', 'Manueller Testlink hinterlegt.');

            return $this->redirectToRoute('app_admin_affiliate_partner_show', ['id' => $id]);
        }

        $targetUrl = trim((string) ($partner->getSettings()['test_url'] ?? ''));

        try {
            $link = $this->linkGenerator->generateTestLink($partner, $targetUrl);
        } catch (UnsafeAffiliateRedirectException|AffiliateApiException|UnsupportedLinkModeException $e) {
            $partner->setLastError($e->getMessage());
            $this->partnerRepository->save($partner);
            $this->auditLogRepository->logPartnerAction($partner, 'test_link_failed', ['message' => $e->getMessage()], $this->getUser()?->getUserIdentifier());
            $this->addFlash('warning', 'Testlink fehlgeschlagen: '.$e->getMessage());

            return $this->redirectToRoute('app_admin_affiliate_partner_show', ['id' => $id]);
        }

        $this->partnerRepository->save($partner);
        $this->auditLogRepository->logPartnerAction($partner, 'test_link_generated', null, $this->getUser()?->getUserIdentifier());
        $this->addFlash('success', 'Testlink erzeugt: '.$link);

        return $this->redirectToRoute('app_admin_affiliate_partner_show', ['id' => $id]);
    }

    #[Route('/partner/{id}/confirm-test', name: 'app_admin_affiliate_partner_confirm_test', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function confirmTest(int $id, Request $request): Response
    {
        $partner = $this->partnerRepository->find($id);
        if (!$partner instanceof AffiliatePartner) {
            throw new NotFoundHttpException('Partner nicht gefunden.');
        }

        $this->assertCsrfTokenValid('affiliate_confirm_test', (string) $request->request->get('_token', ''));

        if ($partner->getTestAffiliateUrl() === null || $partner->getTestGeneratedAt() === null) {
            $this->addFlash('warning', 'Es liegt noch kein Testlink vor.');

            return $this->redirectToRoute('app_admin_affiliate_partner_show', ['id' => $id]);
        }

        $partner->setTestConfirmedAt(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        $this->partnerRepository->save($partner);
        $this->auditLogRepository->logPartnerAction($partner, 'test_link_confirmed', null, $this->getUser()?->getUserIdentifier());
        $this->addFlash('success', 'Testlink bestaetigt. Der Partner kann jetzt aktiviert werden.');

        return $this->redirectToRoute('app_admin_affiliate_partner_show', ['id' => $id]);
    }

    #[Route('/partner/{id}/pause', name: 'app_admin_affiliate_partner_pause', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function pause(int $id, Request $request): Response
    {
        $partner = $this->partnerRepository->find($id);
        if (!$partner instanceof AffiliatePartner) {
            throw new NotFoundHttpException('Partner nicht gefunden.');
        }

        $this->assertCsrfTokenValid('affiliate_pause', (string) $request->request->get('_token', ''));

        if ($partner->getStatus() === PartnerStatus::Active) {
            $this->transition($partner, PartnerStatus::Paused, null);
        }

        $partner->setActive(false);
        $this->partnerRepository->save($partner);
        $this->addFlash('success', 'Partner pausiert.');

        return $this->redirectToRoute('app_admin_affiliate_partner_show', ['id' => $id]);
    }

    #[Route('/partner/{id}/resume', name: 'app_admin_affiliate_partner_resume', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function resume(int $id, Request $request): Response
    {
        $partner = $this->partnerRepository->find($id);
        if (!$partner instanceof AffiliatePartner) {
            throw new NotFoundHttpException('Partner nicht gefunden.');
        }

        $this->assertCsrfTokenValid('affiliate_resume', (string) $request->request->get('_token', ''));

        if ($partner->getStatus() === PartnerStatus::Paused) {
            $this->transition($partner, PartnerStatus::Active, null);
        }

        $partner->setActive(true);
        $this->partnerRepository->save($partner);
        $this->addFlash('success', 'Partner fortgesetzt.');

        return $this->redirectToRoute('app_admin_affiliate_partner_show', ['id' => $id]);
    }

    #[Route('/offer/new/{partnerId}', name: 'app_admin_affiliate_offer_new', requirements: ['partnerId' => '\d+'], methods: ['GET', 'POST'])]
    public function newOffer(int $partnerId, Request $request): Response
    {
        $partner = $this->partnerRepository->find($partnerId);
        if (!$partner instanceof AffiliatePartner) {
            throw new NotFoundHttpException('Partner nicht gefunden.');
        }

        [$offer, $errors] = $this->handleOfferForm($partner, null, $request);

        if ($offer !== null) {
            return $this->redirectToRoute('app_admin_affiliate_offer_edit', ['id' => $offer->getId()]);
        }

        return $this->render('admin/affiliate/offer_form.html.twig', [
            'partner' => $partner,
            'offer' => null,
            'errors' => $errors,
            'data' => $request->request->all(),
            'categories' => self::OFFER_CATEGORIES,
            'destinations' => $this->destinationRepository->findAll(),
        ]);
    }

    #[Route('/offer/{id}/edit', name: 'app_admin_affiliate_offer_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function editOffer(int $id, Request $request): Response
    {
        $offer = $this->offerRepository->find($id);
        if (!$offer instanceof AffiliateOffer) {
            throw new NotFoundHttpException('Angebot nicht gefunden.');
        }

        [$updated, $errors] = $this->handleOfferForm($offer->getPartner(), $offer, $request);

        if ($updated !== null) {
            return $this->redirectToRoute('app_admin_affiliate_partner_show', ['id' => $offer->getPartner()->getId()]);
        }

        return $this->render('admin/affiliate/offer_form.html.twig', [
            'partner' => $offer->getPartner(),
            'offer' => $offer,
            'errors' => $errors,
            'data' => $request->request->all(),
            'categories' => self::OFFER_CATEGORIES,
            'destinations' => $this->destinationRepository->findAll(),
        ]);
    }

    #[Route('/audit', name: 'app_admin_affiliate_audit', methods: ['GET'])]
    public function audit(): Response
    {
        return $this->render('admin/affiliate/audit.html.twig', [
            'logs' => $this->auditLogRepository->findRecent(200),
        ]);
    }

    /**
     * @return array{0: ?AffiliateOffer, 1: list<string>}
     */
    private function handleOfferForm(AffiliatePartner $partner, ?AffiliateOffer $existing, Request $request): array
    {
        $offer = $existing ?? new AffiliateOffer($partner, '', '', '');
        $errors = [];

        if (!$request->isMethod('POST')) {
            return [null, $errors];
        }

        $this->assertCsrfTokenValid('affiliate_offer', (string) $request->request->get('_token', ''));

        $title = trim((string) $request->request->get('title', ''));
        $category = (string) $request->request->get('category', '');
        $targetUrl = trim((string) $request->request->get('targetUrl', ''));
        $manualAffiliateUrl = trim((string) $request->request->get('manualAffiliateUrl', ''));
        $subId = trim((string) $request->request->get('subId', ''));
        $market = trim((string) $request->request->get('market', ''));
        $destinationId = (int) $request->request->get('destination', 0);
        $active = $request->request->get('active') !== null;
        $expiresAt = trim((string) $request->request->get('expiresAt', ''));

        if (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
            $errors[] = 'Titel ist erforderlich (3-150 Zeichen).';
        }

        if (!in_array($category, self::OFFER_CATEGORIES, true)) {
            $errors[] = 'Kategorie ist ungueltig.';
        }

        if ($subId !== '' && preg_match('/^[a-z0-9_-]{1,64}$/', $subId) !== 1) {
            $errors[] = 'Sub-ID darf nur Kleinbuchstaben, Zahlen, - und _ enthalten (max. 64 Zeichen, keine personenbezogenen Daten).';
        }

        if ($market !== '' && preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $market) !== 1) {
            $errors[] = 'Markt muss ein Sprach-/Laendercode sein (z. B. de oder de-DE).';
        }

        if ($expiresAt !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiresAt) !== 1) {
            $errors[] = 'Ablaufdatum muss im Format JJJJ-MM-TT angegeben werden.';
        }

        try {
            $this->validateTargetUrlForOffer($partner, $targetUrl);
        } catch (UnsafeAffiliateRedirectException $e) {
            $errors[] = $e->getMessage();
        }

        $duplicate = $this->offerRepository->findDuplicate($partner, $targetUrl, $existing?->getId());
        if ($duplicate !== null) {
            $errors[] = sprintf('Dublette: Fuer diesen Partner existiert bereits ein Angebot mit derselben Ziel-URL (ID %d).', (int) $duplicate->getId());
        }

        $travelSeason = trim((string) $request->request->get('travelSeason', ''));
        if (mb_strlen($travelSeason) > 100) {
            $errors[] = 'Reisezeitraum/Saison darf maximal 100 Zeichen haben.';
        }

        if ($errors !== []) {
            return [null, $errors];
        }

        $offer->setTitle($title);
        $offer->setCategory($category);
        $offer->setTargetUrl($targetUrl);
        $offer->setSubId($subId !== '' ? $subId : null);
        $offer->setMarket($market !== '' ? $market : null);
        $offer->setActive($active);
        $offer->setExpiresAt($expiresAt !== '' ? new \DateTimeImmutable($expiresAt, new \DateTimeZone('UTC')) : null);
        $offer->setTravelSeason($travelSeason !== '' ? $travelSeason : null);
        $offer->setDestination($destinationId > 0 ? $this->destinationRepository->find($destinationId) : null);

        if ($partner->getLinkMode() === AffiliatePartner::LINK_MODE_MANUAL) {
            try {
                $affiliateUrl = $manualAffiliateUrl === '' ? null : $this->validateManualAffiliateUrl($partner, $manualAffiliateUrl);
            } catch (UnsafeAffiliateRedirectException $e) {
                return [null, [$e->getMessage()]];
            }

            $offer->setAffiliateUrl($affiliateUrl);
            $offer->setLinkType($affiliateUrl !== null ? 'manual' : null);
            $offer->setBuilderVersion(null);
            $offer->setLinkVerifiedAt($affiliateUrl !== null ? new \DateTimeImmutable('now', new \DateTimeZone('UTC')) : null);
        } else {
            try {
                $this->linkGenerator->generateForOffer($offer, $subId !== '' ? $subId : null);
            } catch (UnsafeAffiliateRedirectException|AffiliateApiException|UnsupportedLinkModeException $e) {
                return [null, ['Linkgenerierung fehlgeschlagen: '.$e->getMessage()]];
            }
        }

        $this->offerRepository->save($offer);
        $this->auditLogRepository->logOfferAction(
            $partner,
            $offer,
            $existing === null ? 'offer_created' : 'offer_updated',
            ['link_mode' => $partner->getLinkMode(), 'link_type' => $offer->getLinkType()],
            $this->getUser()?->getUserIdentifier(),
        );

        return [$offer, $errors];
    }

    private function validateTargetUrlForOffer(AffiliatePartner $partner, string $targetUrl): string
    {
        if (!preg_match('~^https://[a-z0-9.-]{3,}(/\S*)?$~i', $targetUrl)) {
            throw new UnsafeAffiliateRedirectException('Ziel-URL muss eine gueltige HTTPS-URL sein.');
        }

        $host = (string) parse_url($targetUrl, PHP_URL_HOST);
        if (!$partner->allowsHost($host)) {
            throw new UnsafeAffiliateRedirectException(sprintf('Ziel-Host "%s" ist fuer diesen Partner nicht freigegeben.', $host));
        }

        return $targetUrl;
    }

    private function validateManualAffiliateUrl(AffiliatePartner $partner, string $url): string
    {
        if (!preg_match('~^https://[a-z0-9.-]{3,}(/\S*)?$~i', $url)) {
            throw new UnsafeAffiliateRedirectException('Affiliate-Link muss eine gueltige HTTPS-URL sein.');
        }

        $host = (string) parse_url($url, PHP_URL_HOST);

        if (!$partner->allowsHost($host) && !$partner->allowsVerifiedHost($host)) {
            throw new UnsafeAffiliateRedirectException(
                sprintf('Affiliate-Host "%s" ist nicht freigegeben. Netzwerk-Hosts muessen als erlaubte Hosts gepflegt werden.', $host),
            );
        }

        return $url;
    }

    private function transition(AffiliatePartner $partner, PartnerStatus $target, ?string $reason): void
    {
        try {
            $this->statusService->transition($partner, $target, $reason, $this->getUser());
            $this->partnerRepository->save($partner);
        } catch (InvalidPartnerStatusTransitionException $e) {
            $this->addFlash('warning', $e->getMessage());

            return;
        }

        if ($target === PartnerStatus::Active) {
            $partner->setActive(true);
            $this->partnerRepository->save($partner);
        }
    }

    /**
     * @return array<string, ?string>
     */
    private function maskedSecrets(AffiliatePartner $partner): array
    {
        $entry = $partner->getCatalogKey() !== null ? $this->catalog->find($partner->getCatalogKey()) : null;
        $masked = [];

        foreach ($entry !== null ? $entry->credentialFields : [] as $field) {
            if ($field->secret) {
                $masked[$field->key] = $this->credentialVault->maskSecret($partner, $field->key);
            }
        }

        return $masked;
    }
}
