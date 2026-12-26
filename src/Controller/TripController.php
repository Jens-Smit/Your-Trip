<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\TripActivityInput;
use App\Dto\TripPlanningRequest;
use App\Entity\Accommodation;
use App\Entity\Place;
use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use App\Entity\TripLodging;
use App\Entity\User;
use App\Repository\AccommodationRepository;
use App\Repository\ActivityRepository;
use App\Repository\AffiliateOfferRepository;
use App\Repository\PlaceRepository;
use App\Repository\TripActivityRepository;
use App\Repository\TripLodgingRepository;
use App\Repository\TransitStopRepository;
use App\Repository\TripRepository;
use App\Repository\TripRouteSegmentRepository;
use App\Security\RateLimiter;
use App\Service\Trip\AiDayAdapter;
use App\Service\Trip\AiDayUnavailableException;
use App\Tourism\GastronomyCategories;
use App\Tourism\SightCategories;
use App\Security\TripVoter;
use App\Service\Billing\PremiumService;
use App\Service\Affiliate\AccommodationOfferMatcher;
use App\Service\Trip\PlannedPlaceValidator;
use App\Service\Trip\TripExportService;
use App\Service\Trip\TripMapService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Message\GenerateTripRouteSegmentsMessage;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class TripController extends AbstractController
{
    private const int AI_DAY_RATE_LIMIT = 10;
    private const int AI_DAY_RATE_WINDOW_SECONDS = 86400;

    public function __construct(
        private readonly TripRepository $tripRepository,
        private readonly TripActivityRepository $activityRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
        private readonly PremiumService $premiumService,
        private readonly TripExportService $exportService,
        private readonly PlaceRepository $placeRepository,
        private readonly AccommodationRepository $accommodationRepository,
        private readonly TripMapService $tripMapService,
        private readonly TripLodgingRepository $lodgingRepository,
        private readonly PlannedPlaceValidator $plannedPlaceValidator,
        private readonly TransitStopRepository $transitStopRepository,
        private readonly MessageBusInterface $messageBus,
        private readonly TripRouteSegmentRepository $routeSegmentRepository,
        private readonly AccommodationOfferMatcher $accommodationOfferMatcher,
        private readonly AffiliateOfferRepository $affiliateOfferRepository,
        private readonly AiDayAdapter $aiDayAdapter,
        private readonly RateLimiter $rateLimiter,
        private readonly ActivityRepository $enrichmentActivityRepository,
    ) {
    }

    #[Route('/trips', name: 'app_trip_index', methods: ['GET'])]
    public function index(#[CurrentUser] User $user): Response
    {
        return $this->render('trips/index.html.twig', [
            'trips' => $this->tripRepository->findByUser($user),
        ]);
    }

    #[Route('/trips/{id}', name: 'app_trip_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, #[CurrentUser] User $user): Response
    {
        $trip = $this->findOwnedTrip($id);
        $isPremium = $this->premiumService->isPremiumActive($user);

        $map = null;
        $accommodations = [];
        $gastronomy = [];
        $destination = $trip->getDestination();
        if ($destination !== null) {
            $accommodations = $this->accommodationRepository->findByDestinationOrderedByName($destination);
            $gastronomy = $this->placeRepository->findByDestinationAndCategories($destination, GastronomyCategories::all(), 500);
            $sights = $this->placeRepository->findByDestinationAndCategories($destination, SightCategories::all(), 500);
            $transitStops = $this->transitStopRepository->findByDestinationOrderedByName($destination);
            $routeSegments = $this->routeSegmentRepository->findByTrip($trip);
            $map = $this->tripMapService->buildMap($trip, $accommodations, $gastronomy, $transitStops, $routeSegments, $sights);
        }

        $lodging = $this->lodgingRepository->findOneByTrip($trip);
        $lodgingOffer = $lodging !== null ? $this->accommodationOfferMatcher->matchForLodging($lodging) : null;

        $transportOffers = $destination !== null
            ? $this->affiliateOfferRepository->findAdvertisedTransportForDestination($destination)
            : [];

        return $this->render('trips/show.html.twig', [
            'trip' => $trip,
            'isPremium' => $isPremium,
            'dayCostsMinor' => $isPremium ? $this->exportService->dayCostsMinor($trip) : [],
            'map' => $map,
            'accommodations' => array_slice($accommodations, 0, 5),
            'gastronomy' => array_slice($gastronomy, 0, 5),
            'lodgingOffer' => $lodgingOffer,
            'transportOffers' => $transportOffers,
        ]);
    }

    /**
     * PB-6: PDF-Export der Reise, nur für Besitzer mit aktivem Premium
     * (Free-Tier erhält einen Hinweis auf den Premium-Tarif).
     */
    #[Route('/trips/{id}/export', name: 'app_trip_export', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function export(int $id, #[CurrentUser] User $user): Response
    {
        $trip = $this->findOwnedTrip($id);

        if (!$this->premiumService->isPremiumActive($user)) {
            $this->addFlash('error', 'Der PDF-Export ist eine Premium-Funktion.');

            return $this->redirectToRoute('app_pricing');
        }

        $document = $this->exportService->renderPdf($trip);

        return new Response($document['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $document['filename']),
        ]);
    }

    #[Route('/trips/{id}/itinerary', name: 'app_trip_itinerary', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function itinerary(int $id): Response
    {
        $trip = $this->findOwnedTrip($id);
        $destination = $trip->getDestination();

        $transportOffers = $destination !== null
            ? $this->affiliateOfferRepository->findAdvertisedTransportForDestination($destination)
            : [];

        $places = $destination !== null ? $this->placeRepository->findByDestination($destination) : [];
        $routeSegments = $this->routeSegmentRepository->findByTrip($trip);

        $dayMaps = [];
        $dayProposals = [];
        $dayDefaults = [];
        foreach ($trip->getDays() as $day) {
            \assert($day instanceof TripDay);
            $dayMaps[$day->getDayIndex()] = $this->tripMapService->buildDayMap($trip, $day, $routeSegments);
            $dayDefaults[$day->getDayIndex()] = $this->defaultStartMinutes($day);
            $proposal = $this->aiDayAdapter->fetchProposal($trip, $day);
            if ($proposal !== null) {
                $dayProposals[$day->getDayIndex()] = $proposal;
            }
        }

        return $this->render('trips/itinerary.html.twig', [
            'trip' => $trip,
            'transportOffers' => $transportOffers,
            'dayMaps' => $dayMaps,
            'dayProposals' => $dayProposals,
            'dayDefaults' => $dayDefaults,
            'places' => $places,
            'route_mode' => TripPlanningRequest::mobilityLabel($trip->getMobility()),
            'aiDayEnabled' => $destination !== null,
        ]);
    }

    /**
     * Default-Startzeit für das Hinzufügen-Popup: nach dem Ende der
     * letzten Aktivität des Tages, auf 30 Minuten aufgerundet;
     * ohne Aktivitäten 09:00.
     */
    private function defaultStartMinutes(TripDay $day): int
    {
        $lastEnd = 0;
        foreach ($day->getActivities() as $activity) {
            \assert($activity instanceof TripActivity);
            $lastEnd = max($lastEnd, $activity->getStartMinutes() + $activity->getDurationMinutes());
        }

        if ($lastEnd === 0) {
            return 540;
        }

        $start = (int) (ceil($lastEnd / 30) * 30);

        return max(480, min($start, 1380));
    }

    /**
     * KI-Vorschlag für einen einzelnen Tag erstellen. Die Reise bleibt
     * unberändert; der Vorschlag wird angezeigt und muss bestätigt werden.
     */
    #[Route('/trips/{id}/days/{dayIndex}/ai/propose', name: 'app_trip_day_ai_propose', requirements: ['id' => '\\d+', 'dayIndex' => '\\d+'], methods: ['POST'])]
    public function proposeDayAi(int $id, int $dayIndex, Request $request, #[CurrentUser] User $user): Response
    {
        $trip = $this->findOwnedTrip($id);
        $day = $this->findDayByIndex($trip, $dayIndex);
        $this->assertCsrfTokenValid('trip_day_ai', (string) $request->request->get('_token', ''));

        if (!$this->rateLimiter->allow('ai_day.user.' . $user->getId(), self::AI_DAY_RATE_LIMIT, self::AI_DAY_RATE_WINDOW_SECONDS)) {
            $this->addFlash('error', 'Zu viele KI-Anpassungen. Bitte versuche es später erneut.');

            return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
        }

        $destination = $trip->getDestination();
        if ($destination === null) {
            $this->addFlash('error', 'Für diese Reise steht keine KI-Anpassung zur Verfügung.');

            return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
        }

        $instruction = trim((string) $request->request->get('instruction', ''));
        if ($instruction === '') {
            $this->addFlash('error', 'Bitte beschreibe kurz, wie der Tag angepasst werden soll.');

            return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
        }

        $places = $this->placeRepository->findByDestination($destination);
        $activities = $this->enrichmentActivityRepository->findReferencableByDestination($destination);

        try {
            $proposal = $this->aiDayAdapter->propose($trip, $day, $instruction, $places, $activities);
            $this->aiDayAdapter->storeProposal($trip, $day, $proposal);
            $this->addFlash('success', sprintf('KI-Vorschlag für Tag %d erstellt. Bitte prüfe und bestätige ihn.', $dayIndex));
        } catch (AiDayUnavailableException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
    }

    #[Route('/trips/{id}/days/{dayIndex}/ai/confirm', name: 'app_trip_day_ai_confirm', requirements: ['id' => '\\d+', 'dayIndex' => '\\d+'], methods: ['POST'])]
    public function confirmDayAi(int $id, int $dayIndex, Request $request): Response
    {
        $trip = $this->findOwnedTrip($id);
        $day = $this->findDayByIndex($trip, $dayIndex);
        $this->assertCsrfTokenValid('trip_day_ai_confirm', (string) $request->request->get('_token', ''));

        $proposal = $this->aiDayAdapter->fetchProposal($trip, $day);
        if ($proposal === null) {
            $this->addFlash('error', 'Es liegt kein KI-Vorschlag für diesen Tag vor.');

            return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
        }

        $destination = $trip->getDestination();
        $places = $destination !== null ? $this->placeRepository->findByDestination($destination) : [];
        $activities = $destination !== null
            ? $this->enrichmentActivityRepository->findReferencableByDestination($destination)
            : [];

        $this->aiDayAdapter->apply($trip, $day, $proposal, $places, $activities);
        $this->aiDayAdapter->clearProposal($trip, $day);
        $this->messageBus->dispatch(new GenerateTripRouteSegmentsMessage((int) $trip->getId()));

        $this->addFlash('success', sprintf('Tag %d wurde gemäß deinem KI-Vorschlag angepasst.', $dayIndex));

        return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
    }

    #[Route('/trips/{id}/days/{dayIndex}/ai/cancel', name: 'app_trip_day_ai_cancel', requirements: ['id' => '\\d+', 'dayIndex' => '\\d+'], methods: ['POST'])]
    public function cancelDayAi(int $id, int $dayIndex, Request $request): Response
    {
        $trip = $this->findOwnedTrip($id);
        $day = $this->findDayByIndex($trip, $dayIndex);
        $this->assertCsrfTokenValid('trip_day_ai_cancel', (string) $request->request->get('_token', ''));

        $this->aiDayAdapter->clearProposal($trip, $day);
        $this->addFlash('success', sprintf('KI-Vorschlag für Tag %d verworfen. Die Reise wurde nicht geändert.', $dayIndex));

        return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
    }

    /**
     * Such-Endpunkt für das Tages-Popup: durchsucht die Orte und die
     * angereicherten Aktivitäten des Reiseziels (Volltext + Kategorie),
     * inklusive Kartenposition und Standard-Dauer.
     */
    #[Route('/trips/{id}/days/{dayIndex}/search', name: 'app_trip_day_search', requirements: ['id' => '\d+', 'dayIndex' => '\d+'], methods: ['GET'])]
    public function daySearch(int $id, int $dayIndex, Request $request): JsonResponse
    {
        $trip = $this->findOwnedTrip($id);
        $this->findDayByIndex($trip, $dayIndex);

        $destination = $trip->getDestination();
        if ($destination === null) {
            $response = $this->json(['items' => [], 'categories' => []]);
            $response->headers->set('Cache-Control', 'no-store, private');

            return $response;
        }

        $query = trim((string) $request->query->get('q', ''));
        $category = trim((string) $request->query->get('category', ''));

        $items = [];
        $categories = [];

        foreach ($this->placeRepository->findByDestination($destination) as $place) {
            \assert($place instanceof Place);
            $categories[$place->getCategory()] = true;

            if ($category !== '' && $place->getCategory() !== $category) {
                continue;
            }

            if ($query !== '' && mb_stripos($place->getName(), $query) === false) {
                continue;
            }

            $items[] = [
                'type' => 'place',
                'ref' => $place->getSlug(),
                'name' => $place->getName(),
                'category' => $place->getCategory(),
                'lat' => $place->getLatitude(),
                'lon' => $place->getLongitude(),
                'durationMinutes' => $place->getVisitDurationMinutes() ?? 90,
                'description' => $place->getDescription(),
            ];
        }

        foreach ($this->enrichmentActivityRepository->findReferencableByDestination($destination) as $enrichment) {
            \assert($enrichment instanceof \App\Entity\Activity);
            $externalId = $enrichment->getExternalId();
            if ($externalId === null) {
                continue;
            }

            $categories[$enrichment->getCategory()] = true;

            if ($category !== '' && $enrichment->getCategory() !== $category) {
                continue;
            }

            if ($query !== '' && mb_stripos($enrichment->getName(), $query) === false) {
                continue;
            }

            $items[] = [
                'type' => 'activity',
                'ref' => $externalId,
                'name' => $enrichment->getName(),
                'category' => $enrichment->getCategory(),
                'lat' => $enrichment->getLatitude(),
                'lon' => $enrichment->getLongitude(),
                'durationMinutes' => 90,
                'description' => null,
            ];
        }

        $categoryNames = array_keys($categories);
        sort($categoryNames);

        $response = $this->json(['items' => $items, 'categories' => $categoryNames]);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    /**
     * Drag-and-Drop-Reihenfolge eines Tages. Die Startzeiten passen sich
     * an: die erste Aktivität behält ihre Startzeit, jede weitere beginnt
     * direkt nach dem Ende der vorherigen.
     */
    #[Route('/trips/{id}/days/{dayIndex}/reorder', name: 'app_trip_day_reorder', requirements: ['id' => '\d+', 'dayIndex' => '\d+'], methods: ['POST'])]
    public function reorderDay(int $id, int $dayIndex, Request $request): JsonResponse
    {
        $trip = $this->findOwnedTrip($id);
        $day = $this->findDayByIndex($trip, $dayIndex);
        $this->assertCsrfTokenValid('trip_day_reorder', (string) $request->request->get('_token', ''));

        $orderedIds = $request->request->all('activityIds');
        if (!is_array($orderedIds) || $orderedIds === [] || in_array('', $orderedIds, true)) {
            return $this->json(['error' => 'Ungültige Reihenfolge.'], 422);
        }

        $activitiesById = [];
        foreach ($day->getActivities() as $activity) {
            \assert($activity instanceof TripActivity);
            $activitiesById[(int) $activity->getId()] = $activity;
        }

        $ordered = [];
        foreach ($orderedIds as $idValue) {
            if (!is_string($idValue) || !ctype_digit($idValue) || !isset($activitiesById[(int) $idValue])) {
                return $this->json(['error' => 'Die Reihenfolge passt nicht zu diesem Tag.'], 422);
            }

            $ordered[] = $activitiesById[(int) $idValue];
        }

        if (count($ordered) !== count($activitiesById)) {
            return $this->json(['error' => 'Die Reihenfolge passt nicht zu diesem Tag.'], 422);
        }

        $previous = null;
        foreach ($ordered as $activity) {
            if ($previous instanceof TripActivity) {
                $startMinutes = $previous->getStartMinutes() + $previous->getDurationMinutes();
                if ($startMinutes + $activity->getDurationMinutes() > 1440) {
                    return $this->json(['error' => 'Diese Reihenfolge passt nicht in einen Tag (Ende nach 24:00 Uhr).'], 422);
                }

                $activity->setStartMinutes($startMinutes);
            }

            $previous = $activity;
        }

        $this->entityManager->flush();
        $this->messageBus->dispatch(new GenerateTripRouteSegmentsMessage((int) $trip->getId()));

        $response = $this->json(['ok' => true]);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    private function findDayByIndex(Trip $trip, int $dayIndex): TripDay
    {
        foreach ($trip->getDays() as $day) {
            if ($day->getDayIndex() === $dayIndex) {
                return $day;
            }
        }

        throw new NotFoundHttpException('Dieser Tag gehört nicht zu deiner Reise.');
    }


    #[Route('/trips/{id}/activities/{activityId}/delete', name: 'app_trip_activity_delete', requirements: ['id' => '\d+', 'activityId' => '\d+'], methods: ['POST'])]
    public function deleteActivity(int $id, int $activityId, Request $request): Response
    {
        $trip = $this->findOwnedTrip($id);
        $this->assertCsrfTokenValid('trip_activity_delete', (string) $request->request->get('_token', ''));

        $activity = $this->activityRepository->find($activityId);
        if (!$activity instanceof TripActivity || !$trip->getDays()->contains($activity->getDay())) {
            throw new NotFoundHttpException('Aktivitaet nicht gefunden.');
        }

        $this->activityRepository->remove($activity);
        $this->messageBus->dispatch(new GenerateTripRouteSegmentsMessage((int) $trip->getId()));
        $this->addFlash('success', 'Aktivitaet entfernt.');

        return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
    }

    #[Route('/trips/{id}/activities', name: 'app_trip_activity_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function addActivity(int $id, Request $request): Response
    {
        $trip = $this->findOwnedTrip($id);
        $this->assertCsrfTokenValid('trip_activity_add', (string) $request->request->get('_token', ''));

        $kind = (string) $request->request->get('kind', TripActivity::KIND_ACTIVITY);

        if ($kind === TripActivity::KIND_MEAL) {
            return $this->addMealFromRecommendation($trip, $request);
        }

        if (!in_array($kind, TripActivity::KINDS, true)) {
            $this->addFlash('error', 'Unbekannte Art des Planelements.');

            return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
        }

        $input = new TripActivityInput(
            trim((string) $request->request->get('title', '')),
            (int) $request->request->get('dayIndex', 0),
            (int) $request->request->get('startMinutes', -1),
            (int) $request->request->get('durationMinutes', 0),
        );

        $violations = $this->validator->validate($input);
        $error = null;
        foreach ($violations as $violation) {
            $error = (string) $violation->getMessage();
            break;
        }

        if ($error !== null) {
            $this->addFlash('error', $error);

            return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
        }

        if (!$input->fitsWithinDay()) {
            $this->addFlash('error', 'Die Aktivitaet endet nach 24:00 Uhr. Bitte Zeit oder Dauer anpassen.');

            return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
        }

        $existingIndexes = [];
        foreach ($trip->getDays() as $candidate) {
            $existingIndexes[] = $candidate->getDayIndex();
        }

        $allowedNextDay = $existingIndexes === []
            ? 1
            : max($existingIndexes) + 1;

        if (!in_array($input->dayIndex, $existingIndexes, true) && $input->dayIndex !== $allowedNextDay) {
            $this->addFlash('error', 'Dieser Tag gehoert nicht zu deiner Reise.');

            return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
        }

        $day = null;
        foreach ($trip->getDays() as $candidate) {
            if ($candidate->getDayIndex() === $input->dayIndex) {
                $day = $candidate;
                break;
            }
        }

        if (!$day instanceof TripDay) {
            $day = new TripDay($trip, $input->dayIndex);
            $trip->addDay($day);
            $this->entityManager->persist($day);
        }

        $activity = new TripActivity($day, $input->title, $input->startMinutes, $input->durationMinutes);

        $placeSlug = trim((string) $request->request->get('placeSlug', ''));
        if ($placeSlug !== '') {
            $place = $this->placeRepository->findOneBySlug($placeSlug);
            if (!$place instanceof Place || $place->getDestination() !== $trip->getDestination()) {
                $this->addFlash('error', 'Dieser Ort gehört nicht zum Reiseziel deiner Reise.');

                return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
            }

            $activity->setPlace($place);
        }

        $activityExternalId = trim((string) $request->request->get('activityExternalId', ''));
        if ($activityExternalId !== '') {
            $enrichment = null;
            $destination = $trip->getDestination();
            if ($destination !== null) {
                foreach ($this->enrichmentActivityRepository->findReferencableByDestination($destination) as $candidate) {
                    if ($candidate->getExternalId() === $activityExternalId) {
                        $enrichment = $candidate;
                        break;
                    }
                }
            }

            if (!$enrichment instanceof \App\Entity\Activity) {
                $this->addFlash('error', 'Diese Aktivität gehört nicht zum Reiseziel deiner Reise.');

                return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
            }

            $activity->setActivity($enrichment);
        }

        $day->addActivity($activity);
        $this->activityRepository->save($activity);
        $this->messageBus->dispatch(new GenerateTripRouteSegmentsMessage((int) $trip->getId()));

        $this->addFlash('success', 'Aktivitaet hinzugefügt.');

        return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
    }

    private function findOwnedTrip(int $id): Trip
    {
        $trip = $this->tripRepository->find($id);
        if (!$trip instanceof Trip) {
            throw new NotFoundHttpException('Reise nicht gefunden.');
        }

        $this->denyAccessUnlessGranted(TripVoter::VIEW, $trip);

        return $trip;
    }

    private const int MEAL_DEFAULT_START_MINUTES = 780;
    private const int MEAL_DEFAULT_DURATION_MINUTES = 90;
    private const int POSITION_BUFFER_MINUTES = 30;

    /**
     * RI-2: takes a gastronomy recommendation over into the day plan as a
     * meal. Title, duration and place come from the stored Place record;
     * start-time collisions are resolved with a buffer.
     */
    private function addMealFromRecommendation(Trip $trip, Request $request): RedirectResponse
    {
        $placeSlug = trim((string) $request->request->get('placeSlug', ''));
        $dayIndex = (int) $request->request->get('dayIndex', 0);
        $startMinutes = (int) $request->request->get('startMinutes', self::MEAL_DEFAULT_START_MINUTES);
        $redirect = $this->redirectToRoute('app_trip_show', ['id' => (string) $trip->getId()]);

        $place = $placeSlug === '' ? null : $this->placeRepository->findOneBySlug($placeSlug);
        if (!$place instanceof Place) {
            $this->addFlash('error', 'Diese Empfehlung wurde nicht gefunden.');

            return $redirect;
        }

        try {
            $this->plannedPlaceValidator->assertValidMealPlace($trip, $place);
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('error', $exception->getMessage());

            return $redirect;
        }

        $day = null;
        foreach ($trip->getDays() as $candidate) {
            if ($candidate->getDayIndex() === $dayIndex) {
                $day = $candidate;
                break;
            }
        }

        if (!$day instanceof TripDay) {
            $this->addFlash('error', 'Dieser Tag gehoert nicht zu deiner Reise.');

            return $redirect;
        }

        $startMinutes = $this->resolveStartPosition($day, $startMinutes);
        if ($startMinutes === null) {
            $this->addFlash('error', 'An diesem Tag ist kein Zeitfenster fuer die Mahlzeit frei.');

            return $redirect;
        }

        $durationMinutes = $place->getVisitDurationMinutes() ?? self::MEAL_DEFAULT_DURATION_MINUTES;
        $durationMinutes = min($durationMinutes, 1440 - $startMinutes);

        $meal = new TripActivity($day, $place->getName(), $startMinutes, max($durationMinutes, 15));
        $meal->setKind(TripActivity::KIND_MEAL);
        $meal->setPlace($place);
        $day->addActivity($meal);
        $this->activityRepository->save($meal);
        $this->messageBus->dispatch(new GenerateTripRouteSegmentsMessage((int) $trip->getId()));

        $this->addFlash('success', sprintf('„%s" wurde als Mahlzeit in den Plan aufgenommen.', $place->getName()));

        return $redirect;
    }

    /**
     * Max one element per start time: shifts the start by a buffer until
     * the slot is free. Returns null when no slot fits into the day.
     */
    private function resolveStartPosition(TripDay $day, int $startMinutes): ?int
    {
        $startMinutes = max(0, min($startMinutes, 1439));

        while ($startMinutes + 15 <= 1440) {
            foreach ($day->getActivities() as $activity) {
                if ($activity->getStartMinutes() === $startMinutes) {
                    $startMinutes += self::POSITION_BUFFER_MINUTES;
                    continue 2;
                }
            }

            return $startMinutes;
        }

        return null;
    }

    /**
     * RI-2: takes an accommodation recommendation over into the trip plan
     * as lodging (one active lodging per trip in stage 1).
     */
    #[Route('/trips/{id}/lodging', name: 'app_trip_lodging_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function addLodging(int $id, Request $request): RedirectResponse
    {
        $trip = $this->findOwnedTrip($id);
        $this->assertCsrfTokenValid('trip_lodging_add', (string) $request->request->get('_token', ''));
        $redirect = $this->redirectToRoute('app_trip_show', ['id' => $id]);

        $accommodationId = (int) $request->request->get('accommodationId', 0);
        $accommodation = $this->accommodationRepository->find($accommodationId);
        if (!$accommodation instanceof Accommodation) {
            $this->addFlash('error', 'Diese Unterkunft wurde nicht gefunden.');

            return $redirect;
        }

        try {
            $this->plannedPlaceValidator->assertValidLodgingAccommodation($trip, $accommodation);
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('error', $exception->getMessage());

            return $redirect;
        }

        if ($this->lodgingRepository->findOneByTrip($trip) !== null) {
            $this->addFlash('error', 'Für diese Reise ist bereits eine Unterkunft im Plan. Entferne sie zuerst, um sie zu ändern.');

            return $redirect;
        }

        $checkInDayIndex = (int) $request->request->get('checkInDayIndex', 0);
        $checkOutDayIndex = (int) $request->request->get('checkOutDayIndex', 0);
        $maxDayIndex = 0;
        foreach ($trip->getDays() as $day) {
            $maxDayIndex = max($maxDayIndex, $day->getDayIndex());
        }

        if ($checkInDayIndex < 1 || $checkOutDayIndex <= $checkInDayIndex || $checkInDayIndex > $maxDayIndex || $checkOutDayIndex > $maxDayIndex + 1) {
            $this->addFlash('error', 'Der Aufenthaltszeitraum passt nicht zu den Tagen deiner Reise.');

            return $redirect;
        }

        $costEur = trim((string) $request->request->get('costEur', ''));
        $estimatedCostMinor = null;

        if ($costEur !== '') {
            $normalized = str_replace(',', '.', $costEur);

            if (!is_numeric($normalized) || (float) $normalized < 0) {
                $this->addFlash('error', 'Bitte eine gueltige Kosteneingabe in Euro angeben.');

                return $redirect;
            }

            $estimatedCostMinor = (int) round((float) $normalized * 100);
        }

        $lodging = new TripLodging($trip, $accommodation, $checkInDayIndex, $checkOutDayIndex);
        $lodging->setEstimatedCostMinor($estimatedCostMinor);
        $this->lodgingRepository->save($lodging);

        $this->addFlash('success', sprintf('„%s" wurde als Unterkunft in den Plan aufgenommen.', $accommodation->getName()));

        return $redirect;
    }

    #[Route('/trips/{id}/lodging/delete', name: 'app_trip_lodging_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function deleteLodging(int $id, Request $request): RedirectResponse
    {
        $trip = $this->findOwnedTrip($id);
        $this->assertCsrfTokenValid('trip_lodging_delete', (string) $request->request->get('_token', ''));

        $lodging = $this->lodgingRepository->findOneByTrip($trip);
        if ($lodging !== null) {
            $this->lodgingRepository->remove($lodging);
            $this->addFlash('success', 'Unterkunft aus dem Plan entfernt.');
        } else {
            $this->addFlash('error', 'Für diese Reise ist keine Unterkunft im Plan.');
        }

        return $this->redirectToRoute('app_trip_show', ['id' => $id]);
    }
}
