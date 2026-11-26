<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use App\Entity\User;
use App\Repository\TripActivityRepository;
use App\Repository\TripRepository;
use App\Security\TripVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class TripController extends AbstractController
{
    public function __construct(
        private readonly TripRepository $tripRepository,
        private readonly TripActivityRepository $activityRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/trips', name: 'app_trip_index')]
    public function index(#[CurrentUser] User $user): Response
    {
        return $this->render('trips/index.html.twig', [
            'trips' => $this->tripRepository->findByUser($user),
        ]);
    }

    #[Route('/trips/{id}', name: 'app_trip_show', requirements: ['id' => '\d+'])]
    public function show(int $id): Response
    {
        $trip = $this->findOwnedTrip($id);

        return $this->render('trips/show.html.twig', [
            'trip' => $trip,
        ]);
    }

    #[Route('/trips/{id}/itinerary', name: 'app_trip_itinerary', requirements: ['id' => '\d+'])]
    public function itinerary(int $id): Response
    {
        $trip = $this->findOwnedTrip($id);

        return $this->render('trips/itinerary.html.twig', [
            'trip' => $trip,
        ]);
    }

    #[Route('/trips/{id}/activities/{activityId}/delete', name: 'app_trip_activity_delete', requirements: ['id' => '\d+', 'activityId' => '\d+'], methods: ['POST'])]
    public function deleteActivity(int $id, int $activityId): Response
    {
        $trip = $this->findOwnedTrip($id);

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

        $title = trim((string) $request->request->get('title'));
        $dayIndex = (int) $request->request->get('dayIndex');
        $startMinutes = (int) $request->request->get('startMinutes');
        $durationMinutes = (int) $request->request->get('durationMinutes');

        if ($title === '' || $startMinutes <= 0 || $durationMinutes <= 0) {
            $this->addFlash('error', 'Bitte Titel, Startzeit und Dauer angeben.');

            return $this->redirectToRoute('app_trip_itinerary', ['id' => $id]);
        }

        $day = null;
        foreach ($trip->getDays() as $candidate) {
            if ($candidate->getDayIndex() === $dayIndex) {
                $day = $candidate;
                break;
            }
        }

        if (!$day instanceof TripDay) {
            $day = new TripDay($trip, $dayIndex);
            $trip->addDay($day);
            $this->entityManager->persist($day);
        }

        $activity = new TripActivity($day, $title, $startMinutes, $durationMinutes);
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
