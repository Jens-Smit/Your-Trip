<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\TripActivityInput;
use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use App\Entity\User;
use App\Repository\AccommodationRepository;
use App\Repository\PlaceRepository;
use App\Repository\TripActivityRepository;
use App\Repository\TripRepository;
use App\Security\TripVoter;
use App\Service\Billing\PremiumService;
use App\Service\Trip\TripExportService;
use App\Service\Trip\TripMapService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class TripController extends AbstractController
{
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
        $destination = $trip->getDestination();
        if ($destination !== null) {
            $map = $this->tripMapService->buildMap(
                $trip,
                $this->accommodationRepository->findByDestinationOrderedByName($destination),
                $this->placeRepository->findGastronomyByDestination($destination),
            );
        }

        return $this->render('trips/show.html.twig', [
            'trip' => $trip,
            'isPremium' => $isPremium,
            'dayCostsMinor' => $isPremium ? $this->exportService->dayCostsMinor($trip) : [],
            'map' => $map,
        ]);
    }

    /**
     * PB-6: PDF-Export der Reise, nur fuer Besitzer mit aktivem Premium
     * (Free-Tier erhaelt einen Hinweis auf den Premium-Tarif).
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

        return $this->render('trips/itinerary.html.twig', [
            'trip' => $trip,
        ]);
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
        $this->addFlash('success', 'Aktivitaet entfernt.');

        return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
    }

    #[Route('/trips/{id}/activities', name: 'app_trip_activity_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function addActivity(int $id, Request $request): Response
    {
        $trip = $this->findOwnedTrip($id);
        $this->assertCsrfTokenValid('trip_activity_add', (string) $request->request->get('_token', ''));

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
        $day->addActivity($activity);
        $this->activityRepository->save($activity);

        $this->addFlash('success', 'Aktivitaet hinzugefuegt.');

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
}
