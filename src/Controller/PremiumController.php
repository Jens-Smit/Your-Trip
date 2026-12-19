<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Invoice;
use App\Entity\Plan;
use App\Entity\Subscription;
use App\Entity\User;
use App\Repository\InvoiceRepository;
use App\Repository\PlanRepository;
use App\Repository\SubscriptionRepository;
use App\Service\Billing\InvoiceDocumentService;
use App\Service\Billing\MollieService;
use App\Service\Billing\PremiumService;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/**
 * PB-4/PB-7: Tarif-, Checkout-, Status-, Kuendigungs- und Belegseiten.
 * Controller schlank: Zahlungslogik liegt im MollieService, Gates im
 * PremiumService, Preise ausschliesslich aus Konfiguration (Env).
 */
final class PremiumController extends AbstractController
{
    public function __construct(
        private readonly PlanRepository $planRepository,
        private readonly SubscriptionRepository $subscriptionRepository,
        private readonly InvoiceRepository $invoiceRepository,
        private readonly PremiumService $premiumService,
        private readonly MollieService $mollieService,
        private readonly InvoiceDocumentService $documentService,
    ) {
    }

    #[Route('/pricing', name: 'app_pricing', methods: ['GET'])]
    public function pricing(): Response
    {
        return $this->render('premium/pricing.html.twig', [
            'plans' => $this->planRepository->findActiveOrdered(),
            'priceMonthlyCents' => $this->premiumService->priceMonthlyCents(),
            'priceAnnualCents' => $this->premiumService->priceAnnualCents(),
            'monthlyComparisonCents' => $this->premiumService->monthlyComparisonCents(),
            'freeMaxTrips' => $this->premiumService->freeMaxTrips(),
            'freeCompanionDailyLimit' => $this->premiumService->companionDailyLimit(null),
            'premiumDailyAiGenerations' => $this->premiumService->dailyAiGenerations(),
        ]);
    }

    #[Route('/premium/checkout/{planKey}', name: 'app_premium_checkout', methods: ['POST'])]
    public function checkout(string $planKey, Request $request, #[CurrentUser] User $user): Response
    {
        $plan = $this->planRepository->findByKey($planKey);
        if (!$plan instanceof Plan || !$plan->isActive()) {
            throw new NotFoundHttpException('Tarif nicht gefunden.');
        }

        // Verbraucherkonformer Checkout: AGB/Widerrufsbelehrung und
        // Verlusthinweis bei sofortigem Vertragsbeginn (Paragraf 356
        // Abs. 5 BGB) sind Pflicht, serverseitig validiert.
        $acceptedTerms = $request->request->has('accept_terms');
        $acceptedLoss = $request->request->has('accept_widerrufsverlust');

        if (!$acceptedTerms || !$acceptedLoss) {
            $this->addFlash('error', 'Bitte bestaetige AGB, Widerrufsbelehrung und den Hinweis zum Widerrufsverlust.');

            return $this->redirectToRoute('app_pricing');
        }

        try {
            $checkoutUrl = $this->mollieService->createCheckout($user, $plan);
        } catch (\LogicException) {
            $this->addFlash('error', 'Es existiert bereits ein Abo für dieses Konto.');

            return $this->redirectToRoute('app_premium_status');
        }

        return new RedirectResponse($checkoutUrl);
    }

    #[Route('/premium/status', name: 'app_premium_status', methods: ['GET'])]
    public function status(#[CurrentUser] User $user): Response
    {
        $subscription = $this->subscriptionRepository->findByUser($user);

        return $this->render('premium/status.html.twig', [
            'subscription' => $subscription,
            'isPremium' => $subscription !== null && $this->premiumService->isPremiumActive($user),
        ]);
    }

    #[Route('/premium/cancel', name: 'app_premium_cancel', methods: ['GET'])]
    public function cancelConfirmation(#[CurrentUser] User $user): Response
    {
        return $this->render('premium/cancel.html.twig', [
            'subscription' => $this->subscriptionRepository->findByUser($user),
        ]);
    }

    #[Route('/premium/cancel', name: 'app_premium_cancel_submit', methods: ['POST'])]
    public function cancel(Request $request, #[CurrentUser] User $user): Response
    {
        $this->assertCsrfTokenValid('premium_cancel', (string) $request->request->get('_token', ''));

        try {
            $subscription = $this->mollieService->cancel($user);
        } catch (\LogicException) {
            $this->addFlash('error', 'Kein kuellbares Abo gefunden.');

            return $this->redirectToRoute('app_premium_status');
        }

        $this->addFlash('success', sprintf(
            'Dein Premium-Abo ist zum Laufzeitende gekuendigt. Premium bleibt bis %s aktiv.',
            $subscription->getNextBillingDate() !== null
                ? $subscription->getNextBillingDate()->format('d.m.Y')
                : 'Laufzeitende',
        ));

        return $this->redirectToRoute('app_premium_status');
    }

    #[Route('/premium/invoices', name: 'app_premium_invoices', methods: ['GET'])]
    public function invoices(#[CurrentUser] User $user): Response
    {
        $subscription = $this->subscriptionRepository->findByUser($user);
        $invoices = [];
        if ($subscription !== null) {
            $invoices = $this->invoiceRepository->findBySubscription((int) $subscription->getId());
        }

        return $this->render('premium/invoices.html.twig', [
            'invoices' => $invoices,
        ]);
    }

    #[Route('/premium/invoices/{id}', name: 'app_premium_invoice_download', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function invoiceDownload(int $id, #[CurrentUser] User $user): Response
    {
        $invoice = $this->invoiceRepository->find($id);
        if (!$invoice instanceof Invoice) {
            throw new NotFoundHttpException('Beleg nicht gefunden.');
        }

        if ($invoice->getSubscription()->getUser()->getId() !== $user->getId()) {
            throw new NotFoundHttpException('Beleg nicht gefunden.');
        }

        $document = $this->documentService->renderPdf($invoice);

        $response = new Response($document['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $document['filename']),
        ]);

        return $response;
    }
}
