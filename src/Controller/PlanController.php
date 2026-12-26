<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\TripPlanningRequest;
use App\Entity\TripPlanningSession;
use App\Entity\User;
use App\Form\TripPlanningRequestType;
use App\Message\GenerateTripMessage;
use App\Repository\AccommodationRepository;
use App\Repository\PlaceRepository;
use App\Repository\TripPlanningSessionRepository;
use App\Repository\TripRepository;
use App\Security\RateLimiter;
use App\Service\Affiliate\AccommodationOfferMatcher;
use App\Service\Billing\PremiumService;
use App\Service\Trip\TripMapService;
use App\Tourism\GastronomyCategories;
use App\Tourism\SightCategories;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class PlanController extends AbstractController
{
    private const int RATE_LIMIT = 20;
    private const int RATE_WINDOW_SECONDS = 3600;

    /** AP-3 + AI limit: AI generation attempts per user per day; beyond
     * this limit the session falls back to a deterministic default draft
     * that is transparently labelled as created without AI. */
    private const int AI_RATE_LIMIT = 10;
    private const int AI_RATE_WINDOW_SECONDS = 86400;

    /** Planning sessions per user per hour (cache-based). Planning requires
     *  an authenticated account, so limits are keyed by user id. */
    private const int SESSION_LIMIT = 10;
    private const int SESSION_WINDOW_SECONDS = 3600;

    public function __construct(
        private readonly TripPlanningSessionRepository $sessionRepository,
        private readonly TripRepository $tripRepository,
        private readonly MessageBusInterface $messageBus,
        private readonly RateLimiter $rateLimiter,
        private readonly \App\Geo\DestinationResolver $destinationResolver,
        private readonly PremiumService $premiumService,
        private readonly PlaceRepository $placeRepository,
        private readonly AccommodationRepository $accommodationRepository,
        private readonly TripMapService $tripMapService,
        private readonly \App\Repository\TransitStopRepository $transitStopRepository,
        private readonly \App\Repository\TripRouteSegmentRepository $routeSegmentRepository,
        private readonly AccommodationOfferMatcher $accommodationOfferMatcher,
    ) {
    }

    #[Route('/plan/new', name: 'app_plan_new', methods: ['GET', 'POST'])]
    public function new(Request $request, #[CurrentUser] User $user): Response
    {
        if ($request->isMethod('POST')) {
            $bucket = 'plan_new.user.' . $user->getId();
            if (!$this->rateLimiter->allow($bucket, self::RATE_LIMIT, self::RATE_WINDOW_SECONDS)) {
                $this->addFlash('error', 'Zu viele Anfragen. Bitte versuche es später erneut.');

                return $this->redirectToRoute('app_plan_new');
            }
        }

        $form = $this->createForm(TripPlanningRequestType::class, $this->initialPlanningRequest($request));
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var TripPlanningRequest $data */
            $data = $form->getData();

            $destination = $this->resolveDestination($data);
            if ($destination === null) {
                $this->addFlash('error', 'Das Reiseziel konnte leider nicht gefunden werden. Bitte versuche es mit einer anderen Eingabe.');

                return $this->redirectToRoute('app_plan_new');
            }

            $data->destinationSlug = $destination->getSlug();

            if (!$this->rateLimiter->allow('plan_session.user.' . $user->getId(), self::SESSION_LIMIT, self::SESSION_WINDOW_SECONDS)) {
                $this->addFlash('error', 'Zu viele Planungssitzungen. Bitte versuche es in einer Stunde erneut.');

                return $this->redirectToRoute('app_plan_new');
            }

            // PB-6: Premium hebt das KI-Limit auf das Konto-Limit
            // (PREMIUM_DAILY_AI_GENERATIONS, Env) an; der Free-Tier bleibt
            // bei 10 Generierungen je Tag und Konto.
            if ($this->premiumService->isPremiumActive($user)) {
                $allowAi = $this->rateLimiter->allow(
                    'ai_generation.user.' . $user->getId(),
                    $this->premiumService->dailyAiGenerations(),
                    self::AI_RATE_WINDOW_SECONDS,
                );
            } else {
                $allowAi = $this->rateLimiter->allow('ai_generation.user.' . $user->getId(), self::AI_RATE_LIMIT, self::AI_RATE_WINDOW_SECONDS);
            }

            $session = new TripPlanningSession(
                bin2hex(random_bytes(32)),
                $destination->getSlug(),
                $data,
                $allowAi,
            );
            $session->setUser($user);
            $this->sessionRepository->save($session);

            $this->messageBus->dispatch(new GenerateTripMessage($session->getToken()));

            return $this->redirectToRoute('app_plan_result', ['token' => $session->getToken()]);
        }

        return $this->render('plan/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/plan/{token}', name: 'app_plan_result', requirements: ['token' => '[a-f0-9]{64}'], methods: ['GET'])]
    public function result(string $token, #[CurrentUser] User $user): Response
    {
        $session = $this->findSession($token, $user);

        $trip = $session->getTrip();

        // Nutzerwunsch: auch Basis-Entwürfe (ohne KI) landen verlässlich
        // unter "Meine Reisen", damit sie dort bearbeitet werden können.
        // Der Entwurf wird daher bei der ersten Anzeige automatisch dem
        // Konto zugeordnet (soweit das Tarif-Limit es erlaubt); der
        // Bestätigungs-Button bleibt als Fallback für den Limit-Fall.
        $autoSaved = false;
        if ($session->getStatus() === 'completed' && $trip !== null && $trip->getUser() === null) {
            if ($this->premiumService->isPremiumActive($user)
                || $this->tripRepository->countByUser($user) < $this->premiumService->freeMaxTrips()) {
                $trip->setUser($user);
                $this->tripRepository->save($trip);
                $autoSaved = true;
                $this->addFlash('success', 'Die Reise wurde automatisch in deinem Konto gespeichert und kann unter „Meine Reisen“ bearbeitet werden.');
            }
        }
        $map = null;
        $accommodations = [];
        $gastronomy = [];

        if ($trip !== null && $trip->getDestination() !== null) {
            $destination = $trip->getDestination();
            $accommodations = $this->accommodationRepository->findByDestinationOrderedByName($destination);
            $gastronomy = $this->placeRepository->findByDestinationAndCategories($destination, GastronomyCategories::all(), 500);
            $sights = $this->placeRepository->findByDestinationAndCategories($destination, SightCategories::all(), 500);
            $transitStops = $this->transitStopRepository->findByDestinationOrderedByName($destination);
            $routeSegments = $this->routeSegmentRepository->findByTrip($trip);
            $map = $this->tripMapService->buildMap($trip, $accommodations, $gastronomy, $transitStops, $routeSegments, $sights);
        }

        $lodgingOffer = null;
        $resultTrip = $session->getTrip();
        $resultLodging = $resultTrip !== null ? $resultTrip->getLodgings()->first() : false;
        if ($resultLodging instanceof \App\Entity\TripLodging) {
            $lodgingOffer = $this->accommodationOfferMatcher->matchForLodging($resultLodging);
        }

        $response = $this->render('plan/result.html.twig', [
            'session' => $session,
            'map' => $map,
            'autoSaved' => $autoSaved,
            'accommodations' => array_slice($accommodations, 0, 5),
            'gastronomy' => array_slice($gastronomy, 0, 5),
            'lodgingOffer' => $lodgingOffer,
            'route_mode' => $this->routeModeLabel($session),
        ]);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }

    private function routeModeLabel(TripPlanningSession $session): ?string
    {
        $mobility = is_string($session->getPayload()['mobility'] ?? null) ? $session->getPayload()['mobility'] : null;

        return match ($mobility) {
            TripPlanningRequest::MOBILITY_WALK => 'Zu Fuss',
            TripPlanningRequest::MOBILITY_PUBLIC => 'Oeffentliche Verkehrsmittel',
            TripPlanningRequest::MOBILITY_CAR => 'PKW (Parkplatz zu Parkplatz, letzter Abschnitt zu Fuss)',
            TripPlanningRequest::MOBILITY_BIKE => 'Fahrrad',
            default => null,
        };
    }

    #[Route('/plan/{token}/status', name: 'app_plan_status', requirements: ['token' => '[a-f0-9]{64}'], methods: ['GET'])]
    public function status(string $token, #[CurrentUser] User $user): JsonResponse
    {
        $session = $this->findSession($token, $user);

        $response = new JsonResponse([
            'status' => $session->getStatus(),
            'warnings' => $session->getWarnings(),
            // M5: progress or failure message, e.g. the enrichment
            // intermediate state while the generation waits for data.
            'message' => $session->getMessage(),
        ]);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }

    #[Route('/plan/{token}/save', name: 'app_plan_save', requirements: ['token' => '[a-f0-9]{64}'], methods: ['POST'])]
    public function save(string $token, Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $session = $this->findSession($token, $user);
        $this->assertCsrfTokenValid('plan_save', (string) $request->request->get('_token', ''));

        $trip = $session->getTrip();

        if ($trip === null) {
            $this->addFlash('error', 'Diese Planung hat noch keinen Reiseentwurf.');

            return $this->redirectToRoute('app_plan_result', ['token' => $token]);
        }

        if ($trip->getUser() === null) {
            // PB-6: Free-Tier speichert maximal PREMIUM_FREE_MAX_TRIPS
            // aktive Reisen; Premium ist unbegrenzt.
            if (!$this->premiumService->isPremiumActive($user)
                && $this->tripRepository->countByUser($user) >= $this->premiumService->freeMaxTrips()) {
                $this->addFlash('error', sprintf(
                    'Im kostenlosen Tarif kannst du maximal %d Reisen speichern. Premium hebt das Limit auf.',
                    $this->premiumService->freeMaxTrips(),
                ));

                return $this->redirectToRoute('app_pricing');
            }

            $trip->setUser($user);
            $this->tripRepository->save($trip);
            $this->addFlash('success', 'Die Reise wurde in deinem Konto gespeichert.');
        }

        return $this->redirectToRoute('app_trip_show', ['id' => (string) $trip->getId()]);
    }

    private function initialPlanningRequest(Request $request): TripPlanningRequest
    {
        $data = new TripPlanningRequest();
        if (!$request->isMethod('GET')) {
            return $data;
        }

        $destination = $request->query->get('destination');
        if (is_string($destination)) {
            $data->destinationQuery = trim($destination) ?: null;
        }

        $adults = $request->query->get('adults');
        if (is_string($adults) && ctype_digit($adults)) {
            $data->adults = max(1, min(19, (int) $adults));
        }

        $startDate = $request->query->get('startDate');
        if (is_string($startDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) === 1) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $startDate);
            if ($date !== false && $date->format('Y-m-d') === $startDate) {
                $data->startDate = $date;
                $data->endDate = $date;
            }
        }

        return $data;
    }

    private function resolveDestination(TripPlanningRequest $request): ?\App\Entity\Destination
    {
        $query = trim($request->destinationQuery ?? '');

        if ($query === '') {
            return null;
        }

        try {
            $destination = $this->destinationResolver->resolve($query);
        } catch (\Throwable) {
            return null;
        }

        return $destination;
    }

    private function findSession(string $token, User $user): TripPlanningSession
    {
        $session = $this->sessionRepository->findOneByToken($token);
        if ($session === null || !$session->isOwnedBy($user)) {
            throw new NotFoundHttpException('Planungssitzung nicht gefunden.');
        }

        if ($session->isExpired(new \DateTimeImmutable('now', new \DateTimeZone('UTC')))) {
            throw new NotFoundHttpException('Planungssitzung nicht gefunden.');
        }

        return $session;
    }
}
