<?php

declare(strict_types=1);

namespace App\Service\Trip;

use App\Dto\TripDraft;
use App\Entity\Activity;
use App\Entity\Place;
use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use Doctrine\ORM\EntityManagerInterface;

final class TripDraftPersister
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * M2: draft entries may reference a place (slug) or an enrichment
     * activity (externalId); both links are persisted on the trip.
     *
     * @param list<Place>          $places
     * @param list<Activity>       $activities
     * @param array<string, mixed> $payload
     */
    public function persistDraft(TripDraft $draft, string $title, array $payload, array $places, array $activities = []): Trip
    {
        $adults = is_int($payload['adults'] ?? null) ? $payload['adults'] : 2;
        $children = is_int($payload['children'] ?? null) ? $payload['children'] : 0;
        $trip = new Trip($title, $adults, $children);

        $startDate = isset($payload['startDate']) && is_string($payload['startDate']) && $payload['startDate'] !== ''
            ? new \DateTimeImmutable($payload['startDate'], new \DateTimeZone('UTC'))
            : null;
        $endDate = isset($payload['endDate']) && is_string($payload['endDate']) && $payload['endDate'] !== ''
            ? new \DateTimeImmutable($payload['endDate'], new \DateTimeZone('UTC'))
            : null;

        $trip->setStartDate($startDate);
        $trip->setEndDate($endDate);
        $trip->setCurrency(is_string($payload['currency'] ?? null) ? $payload['currency'] : 'EUR');
        $trip->setBudgetTotalMinor(isset($payload['budgetTotalMinor']) && is_int($payload['budgetTotalMinor']) ? $payload['budgetTotalMinor'] : null);
        $trip->setNotes(is_string($payload['notes'] ?? null) ? $payload['notes'] : null);
        $trip->setMobility(is_string($payload['mobility'] ?? null) ? $payload['mobility'] : null);

        $placesBySlug = [];
        foreach ($places as $place) {
            $placesBySlug[$place->getSlug()] = $place;
        }

        $activitiesByExternalId = [];
        foreach ($activities as $activity) {
            $externalId = $activity->getExternalId();
            if ($externalId !== null) {
                $activitiesByExternalId[$externalId] = $activity;
            }
        }

        foreach ($draft->days as $draftDay) {
            $day = new TripDay($trip, $draftDay->dayIndex);
            $day->setDate($startDate !== null ? $startDate->modify(sprintf('+%d day', $draftDay->dayIndex - 1)) : null);
            $trip->addDay($day);

            foreach ($draftDay->activities as $draftActivity) {
                $activity = new TripActivity(
                    $day,
                    $draftActivity->title,
                    $draftActivity->startMinutes,
                    $draftActivity->durationMinutes,
                );
                $activity->setDescription($draftActivity->description);
                $activity->setEstimatedCostMinor($draftActivity->estimatedCostMinor);
                $activity->setPlace($draftActivity->placeSlug !== null ? ($placesBySlug[$draftActivity->placeSlug] ?? null) : null);
                $activity->setActivity($draftActivity->activityId !== null ? ($activitiesByExternalId[$draftActivity->activityId] ?? null) : null);
                $day->addActivity($activity);
            }
        }

        $this->entityManager->persist($trip);
        $this->entityManager->flush();

        return $trip;
    }
}
