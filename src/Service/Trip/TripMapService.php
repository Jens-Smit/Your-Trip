<?php

declare(strict_types=1);

namespace App\Service\Trip;

use App\Dto\MapMarker;
use App\Dto\MapRoute;
use App\Dto\TripMapView;
use App\Entity\Accommodation;
use App\Entity\Place;
use App\Entity\Trip;
use App\Entity\TransitStop;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use App\Entity\TripRouteSegment;
use App\Tourism\GastronomyCategories;
use App\Tourism\SightCategories;

/**
 * Builds the view model for the tour map (requirement 2/8): markers for
 * planned activities, accommodations and gastronomy plus per-day
 * connections between the visited places. Connections are straight
 * lines (air distance), clearly labelled as estimates - no routing
 * service is called and no route data is invented. The map itself is
 * rendered client-side with Leaflet on OpenStreetMap tiles.
 */
final class TripMapService
{
    /**
     * @param list<Accommodation>    $accommodations
     * @param list<Place>            $gastronomy
     * @param list<TransitStop>      $transitStops RI-6: zugeschaltbare eigene Ebene
     * @param list<TripRouteSegment> $routeSegments RI-7: echte Strecken, wenn vorhanden
     * @param list<Place>            $sights      Sehenswürdigkeiten am Reiseziel
     */
    public function buildMap(Trip $trip, array $accommodations, array $gastronomy, array $transitStops = [], array $routeSegments = [], array $sights = []): TripMapView
    {
        $markers = [];
        $routes = [];
        $transitMarkers = [];

        $chainSegmentsByDay = [];
        foreach ($routeSegments as $segment) {
            \assert($segment instanceof TripRouteSegment);
            if ($segment->getFromActivity() !== null && $segment->getToActivity() !== null && $segment->getGeometry() !== null) {
                $chainSegmentsByDay[$segment->getDay()->getId()][] = $segment;
            }
        }

        foreach ($trip->getDays() as $day) {
            \assert($day instanceof TripDay);
            [$dayMarkers, $dayRoute] = $this->buildDayMarkersAndRoute($day, $chainSegmentsByDay[$day->getId()] ?? [], $trip->getMobility());
            foreach ($dayMarkers as $marker) {
                $markers[] = $marker;
            }

            if ($dayRoute !== null) {
                $routes[] = $dayRoute;
            }
        }

        foreach ($trip->getLodgings() as $lodging) {
            \assert($lodging instanceof \App\Entity\TripLodging);
            $lodgingAccommodation = $lodging->getAccommodation();
            $markers[] = new MapMarker(
                $lodgingAccommodation->getLatitude(),
                $lodgingAccommodation->getLongitude(),
                $lodgingAccommodation->getName(),
                'lodging',
                sprintf('Tag %d bis Tag %d', $lodging->getCheckInDayIndex(), $lodging->getCheckOutDayIndex()),
            );
        }

        foreach ($accommodations as $accommodation) {
            \assert($accommodation instanceof Accommodation);
            $markers[] = new MapMarker(
                $accommodation->getLatitude(),
                $accommodation->getLongitude(),
                $accommodation->getName(),
                'accommodation',
            );
        }

        foreach ($gastronomy as $place) {
            \assert($place instanceof Place);
            if (!in_array($place->getCategory(), GastronomyCategories::all(), true)) {
                continue;
            }

            $markers[] = new MapMarker(
                $place->getLatitude(),
                $place->getLongitude(),
                $place->getName(),
                'gastronomy',
            );
        }

        foreach ($sights as $place) {
            \assert($place instanceof Place);
            $markers[] = new MapMarker(
                $place->getLatitude(),
                $place->getLongitude(),
                $place->getName(),
                'sight',
                SightCategories::LABELS[$place->getCategory()] ?? null,
            );
        }

        foreach ($transitStops as $stop) {
            \assert($stop instanceof TransitStop);
            $transitMarkers[] = new MapMarker(
                $stop->getLatitude(),
                $stop->getLongitude(),
                $stop->getName(),
                'transit',
                $stop->getLines(),
            );
        }

        $destination = $trip->getDestination();

        return new TripMapView(
            $markers,
            $routes,
            $destination?->getLatitude(),
            $destination?->getLongitude(),
            $destination?->getName() ?? '',
            $transitMarkers,
        );
    }

    /**
     * View model for a single day: markers for the day's place-bound
     * activities and the day's tour route. Only the requested day is
     * included, so each day can render its own map.
     *
     * @param list<TripRouteSegment> $routeSegments RI-7: echte Strecken, wenn vorhanden
     */
    public function buildDayMap(Trip $trip, TripDay $day, array $routeSegments = []): TripMapView
    {
        $markers = [];
        $routes = [];

        $chainSegments = [];
        foreach ($routeSegments as $segment) {
            \assert($segment instanceof TripRouteSegment);
            if ($segment->getFromActivity() !== null && $segment->getToActivity() !== null && $segment->getGeometry() !== null) {
                $chainSegments[] = $segment;
            }
        }

        [$markers, $route] = $this->buildDayMarkersAndRoute($day, $chainSegments, $trip->getMobility());
        if ($route !== null) {
            $routes[] = $route;
        }

        $destination = $trip->getDestination();

        return new TripMapView(
            $markers,
            $routes,
            $destination?->getLatitude(),
            $destination?->getLongitude(),
            $destination?->getName() ?? '',
        );
    }

    /**
     * @param list<TripRouteSegment> $chainSegments
     *
     * @return array{0: list<MapMarker>, 1: MapRoute|null}
     */
    private function buildDayMarkersAndRoute(TripDay $day, array $chainSegments, ?string $mobility = null): array
    {
        $markers = [];
        $dayPlaces = [];
        $dayActivities = [];
        foreach ($day->getActivities() as $activity) {
            $place = $activity->getPlace();
            if ($place === null) {
                continue;
            }

            $dayPlaces[] = $place;
            $dayActivities[] = $activity;
            $markers[] = new MapMarker(
                $place->getLatitude(),
                $place->getLongitude(),
                $activity->getTitle(),
                $activity->getKind() === \App\Entity\TripActivity::KIND_MEAL ? 'meal' : 'activity',
            );
        }

        if (count($dayPlaces) < 2) {
            return [$markers, null];
        }

        $points = [];
        $labels = [];
        foreach ($dayPlaces as $place) {
            $points[] = ['lat' => $place->getLatitude(), 'lon' => $place->getLongitude()];
            $labels[] = $place->getName();
        }

        $realRoute = $this->buildRoutedDay($day, $dayActivities, $chainSegments, $mobility);

        return [$markers, $realRoute ?? new MapRoute($points, $labels, $day->getDayIndex(), null, null, null, $mobility)];
    }

    /**
     * Builds the day route from real segment geometries when the chain of
     * consecutive place-bound activities is complete; null keeps the
     * existing straight-line route.
     *
     * @param list<TripActivity>     $activities
     * @param list<TripRouteSegment> $segments
     */
    private function buildRoutedDay(TripDay $day, array $activities, array $segments, ?string $mobility = null): ?MapRoute
    {
        if (count($activities) < 2 || $segments === []) {
            return null;
        }

        $segmentByPair = [];
        foreach ($segments as $segment) {
            $from = $segment->getFromActivity();
            $to = $segment->getToActivity();
            \assert($from instanceof TripActivity && $to instanceof TripActivity);
            $segmentByPair[$from->getId().'-'.$to->getId()] = $segment;
        }

        $points = [];
        $labels = [];
        $distanceMeters = 0;
        $durationSeconds = 0;

        for ($index = 1, $count = count($activities); $index < $count; ++$index) {
            $from = $activities[$index - 1];
            $to = $activities[$index];
            $segment = $segmentByPair[$from->getId().'-'.$to->getId()] ?? null;

            if ($segment === null) {
                return null;
            }

            foreach ($segment->getGeometry() ?? [] as $coordinate) {
                $points[] = ['lat' => $coordinate[0], 'lon' => $coordinate[1]];
            }

            $labels[] = $from->getTitle();
            $distanceMeters += $segment->getDistanceMeters();
            $durationSeconds += $segment->getDurationSeconds();
        }

        $labels[] = $activities[count($activities) - 1]->getTitle();

        return new MapRoute($points, $labels, $day->getDayIndex(), TripRouteSegment::SOURCE_ORS, $distanceMeters, $durationSeconds, $mobility);
    }
}
