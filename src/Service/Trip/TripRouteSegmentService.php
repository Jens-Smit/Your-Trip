<?php

declare(strict_types=1);

namespace App\Service\Trip;

use App\Entity\TransitStop;
use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use App\Entity\TripRouteSegment;
use App\Repository\TransitStopRepository;
use App\Repository\TripRouteSegmentRepository;
use App\Routing\Contract\RoutingGatewayInterface;
use App\Routing\Dto\RouteResult;
use App\Routing\RoutingProfile;
use App\Service\Geo\DistanceCalculator;
use Doctrine\ORM\EntityManagerInterface;

/**
 * RI-7: builds real route segments for a trip (worker side, never in the
 * render path). Idempotent and deterministic: the segments of a day are
 * discarded and rebuilt; without routing data the existing air-line
 * display stays in place (no fake routing). Also computes the walking leg
 * to the nearest transit stop per plan element (fallback: transparent
 * straight-line estimate, source fallback_air).
 */
final class TripRouteSegmentService
{
    private const float WALK_METERS_PER_SECOND = 1.39; // ca. 5 km/h
    private const int MAX_TRANSIT_WALK_METERS = 5000;

    public function __construct(
        private readonly RoutingGatewayInterface $routingGateway,
        private readonly TripRouteSegmentRepository $segmentRepository,
        private readonly TransitStopRepository $transitStopRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly DistanceCalculator $distanceCalculator,
    ) {
    }

    public function regenerateForTrip(Trip $trip): void
    {
        $profile = RoutingProfile::fromMobility($trip->getMobility() ?? '');

        foreach ($trip->getDays() as $day) {
            \assert($day instanceof TripDay);
            $this->regenerateForDay($day, $profile);
        }

        $this->entityManager->flush();
    }

    /**
     * @param string|null $profile internal routing profile for the day chain
     *                             (null keeps only transit-walk segments)
     */
    public function regenerateForDay(TripDay $day, ?string $profile): void
    {
        $this->segmentRepository->removeForDay($day);

        $activities = [];
        foreach ($day->getActivities() as $activity) {
            \assert($activity instanceof TripActivity);
            $activities[] = $activity;
        }

        usort($activities, static fn (TripActivity $a, TripActivity $b) => $a->getStartMinutes() <=> $b->getStartMinutes());

        if ($profile !== null) {
            for ($index = 1, $count = count($activities); $index < $count; ++$index) {
                $from = $activities[$index - 1];
                $to = $activities[$index];

                $fromPlace = $from->getPlace();
                $toPlace = $to->getPlace();

                if ($fromPlace === null || $toPlace === null) {
                    continue;
                }

                $route = $this->routingGateway->findRoute(
                    $profile,
                    $fromPlace->getLatitude(),
                    $fromPlace->getLongitude(),
                    $toPlace->getLatitude(),
                    $toPlace->getLongitude(),
                );

                if ($route === null) {
                    // Ohne Routing-Daten bleibt die bestehende Luftlinien-Anzeige.
                    continue;
                }

                $this->persistSegment($day, $route, $profile, $from, $to);
            }
        }

        $this->generateTransitWalkSegments($day, $activities);
    }

    /**
     * @param list<TripActivity> $activities
     */
    private function generateTransitWalkSegments(TripDay $day, array $activities): void
    {
        $destination = $day->getTrip()->getDestination();
        if ($destination === null) {
            return;
        }

        $stops = $this->transitStopRepository->findByDestinationOrderedByName($destination);
        if ($stops === []) {
            return;
        }

        foreach ($activities as $activity) {
            $place = $activity->getPlace();
            if ($place === null) {
                continue;
            }

            $nearestStop = null;
            $nearestDistance = null;
            foreach ($stops as $stop) {
                \assert($stop instanceof TransitStop);
                $distance = $this->distanceCalculator->distance(
                    $place->getLatitude(),
                    $place->getLongitude(),
                    $stop->getLatitude(),
                    $stop->getLongitude(),
                ) * 1000.0;

                if ($nearestDistance === null || $distance < $nearestDistance) {
                    $nearestDistance = $distance;
                    $nearestStop = $stop;
                }
            }

            if ($nearestStop === null || $nearestDistance > (float) self::MAX_TRANSIT_WALK_METERS) {
                continue;
            }

            $route = $this->routingGateway->findRoute(
                RoutingProfile::WALK,
                $place->getLatitude(),
                $place->getLongitude(),
                $nearestStop->getLatitude(),
                $nearestStop->getLongitude(),
            );

            if ($route !== null) {
                $segment = new TripRouteSegment(
                    $day,
                    RoutingProfile::WALK,
                    $route->distanceMeters,
                    $route->durationSeconds,
                    $route->source,
                );
            } else {
                // Transparente Luftlinien-Schaetzung, klar gekennzeichnet.
                $segment = new TripRouteSegment(
                    $day,
                    RoutingProfile::WALK,
                    (int) round($nearestDistance),
                    (int) round($nearestDistance / self::WALK_METERS_PER_SECOND),
                    TripRouteSegment::SOURCE_FALLBACK_AIR,
                );
            }

            $segment->setFromActivity($activity);
            $segment->setTransitStop($nearestStop);
            $day->addRouteSegment($segment);
            $this->entityManager->persist($segment);
        }
    }

    private function persistSegment(TripDay $day, RouteResult $route, string $profile, TripActivity $from, TripActivity $to): void
    {
        $segment = new TripRouteSegment(
            $day,
            $profile,
            $route->distanceMeters,
            $route->durationSeconds,
            $route->source,
        );
        $segment->setFromActivity($from);
        $segment->setToActivity($to);
        $segment->setGeometry($route->polyline);
        $day->addRouteSegment($segment);
        $this->entityManager->persist($segment);
    }
}
