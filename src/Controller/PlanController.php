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
use App\Service\Billing\PremiumService;
use App\Service\Trip\TripMapService;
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

    /** AP-3/AP-5 + KI-Pflicht: AI generation attempts per IP per day; beyond
     * this limit the session fails transparently (no deterministic fallback
     * any more, requirement 1). */
    private const int AI_RATE_LIMIT = 10;
    private const int AI_RATE_WINDOW_SECONDS = 86400;

    /** AP-5: anonymous planning sessions per IP per hour (cache-based,
     * hashed; no personal data is stored persistently). */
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
    ) {
    }

    #[Route('/plan/new', name: 'app_plan_new', methods: ['GET', 'POST'])]
    public function new(Request $request, #[CurrentUser] ?User $user): Response
    {
        if ($request->isMethod('POST')) {
            $bucket = 'plan_new.' . ($request->getClientIp() ?? 'unknown');
            if (!$this->rateLimiter->allow($bucket, self::RATE_LIMIT, self::RATE_WINDOW_SECONDS)) {
                $this->addFlash('error', 'Zu viele Anfragen. Bitte versuche es spaeter erneut.');

                return $this->redirectToRoute('app_plan_new');
            }
        }

        $form = $this->createForm(TripPlanningRequestType::class, new TripPlanningRequest());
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

            $ipBucket = $request->getClientIp() ?? 'unknown';
            if (!$this->rateLimiter->allow('plan_session.' . $ipBucket, self::SESSION_LIMIT, self::SESSION_WINDOW_SECONDS)) {
                $this->addFlash('error', 'Zu viele Planungssitzungen. Bitte versuche es in einer Stunde erneut.');

                return $this->redirectToRoute('app_plan_new');
            }

            // PB-6: Premium hebt das KI-Limit von 10 je Tag je IP auf ein
            // Konto-Limit (PREMIUM_DAILY_AI_GENERATIONS, Env) auf; der
            // Free-Tier bleibt unveraendert (10 je Tag je IP).
            if ($user !== null && $this->premiumService->isPremiumActive($user)) {
                $allowAi = $this->rateLimiter->allow(
                    'ai_generation.user.' . $user->getId(),
                    $this->premiumService->dailyAiGenerations(),
                    self::AI_RATE_WINDOW_SECONDS,
                );
            } else {
                $allowAi = $this->rateLimiter->allow('ai_generation.' . $ipBucket, self::AI_RATE_LIMIT, self::AI_RATE_WINDOW_SECONDS);
            }

            $session = new TripPlanningSession(
                bin2hex(random_bytes(32)),
                $destination->getSlug(),
                $data,
                $allowAi,
            );
            $this->sessionRepository->save($session);

            $this->messageBus->dispatch(new GenerateTripMessage($session->getToken()));

            return $this->redirectToRoute('app_plan_result', ['token' => $session->getToken()]);
        }

        return $this->render('plan/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/plan/{token}', name: 'app_plan_result', requirements: ['token' => '[a-f0-9]{64}'], methods: ['GET'])]
    public function result(string $token): Response
    {
        $session = $this->findSession($token);

        $trip = $session->getTrip();
        $map = null;
        $accommodations = [];
        $gastronomy = [];

        if ($trip !== null && $trip->getDestination() !== null) {
            $destination = $trip->getDestination();
            $accommodations = $this->accommodationRepository->findByDestinationOrderedByName($destination);
            $gastronomy = $this->placeRepository->findGastronomyByDestination($destination);
            $map = $this->tripMapService->buildMap($trip, $accommodations, $gastronomy);
        }

        $response = $this->render('plan/result.html.twig', [
            'session' => $session,
            'map' => $map,
            'accommodations' => array_slice($accommodations, 0, 5),
            'gastronomy' => array_slice($gastronomy, 0, 5),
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
    public function status(string $token): JsonResponse
    {
        $session = $this->findSession($token);

        $response = new JsonResponse([
            'status' => $session->getStatus(),
            'warnings' => $session->getWarnings(),
        ]);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }

    #[Route('/plan/{token}/save', name: 'app_plan_save', requirements: ['token' => '[a-f0-9]{64}'], methods: ['POST'])]
    public function save(string $token, Request $request, #[CurrentUser] ?User $user): RedirectResponse
    {
        $session = $this->findSession($token);
        $this->assertCsrfTokenValid('plan_save', (string) $request->request->get('_token', ''));

        $trip = $session->getTrip();

        if ($trip === null) {
            $this->addFlash('error', 'Diese Planung hat noch keinen Reiseentwurf.');

            return $this->redirectToRoute('app_plan_result', ['token' => $token]);
        }

        if ($trip->getUser() !== null && $trip->getUser()->getId() !== $user?->getId()) {
            $this->addFlash('error', 'Diese Reise wurde bereits einem anderen Konto zugeordnet.');

            return $this->redirectToRoute('app_plan_result', ['token' => $token]);
        }

        if ($user !== null && $trip->getUser() === null) {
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

            return $this->redirectToRoute('app_trip_show', ['id' => (string) $trip->getId()]);
        }

        return $this->redirectToRoute('app_trip_show', ['id' => (string) $trip->getId()]);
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

    private function findSession(string $token): TripPlanningSession
    {
        $session = $this->sessionRepository->findOneByToken($token);
        if ($session === null) {
            throw new NotFoundHttpException('Planungssitzung nicht gefunden.');
        }

        if ($session->isExpired(new \DateTimeImmutable('now', new \DateTimeZone('UTC')))) {
            throw new NotFoundHttpException('Planungssitzung nicht gefunden.');
        }

        return $session;
    }
}
