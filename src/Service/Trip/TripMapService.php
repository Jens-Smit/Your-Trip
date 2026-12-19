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
use App\Entity\TripDay;
use App\Tourism\GastronomyCategories;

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
     * @param list<Accommodation> $accommodations
     * @param list<Place>         $gastronomy
     * @param list<TransitStop>   $transitStops RI-6: zugeschaltbare eigene Ebene
     */
    public function buildMap(Trip $trip, array $accommodations, array $gastronomy, array $transitStops = []): TripMapView
    {
        $markers = [];
        $routes = [];
        $transitMarkers = [];

        foreach ($trip->getDays() as $day) {
            \assert($day instanceof TripDay);
            $dayPlaces = [];
            foreach ($day->getActivities() as $activity) {
                $place = $activity->getPlace();
                if ($place === null) {
                    continue;
                }

                $dayPlaces[] = $place;
                $markers[] = new MapMarker(
                    $place->getLatitude(),
                    $place->getLongitude(),
                    $activity->getTitle(),
                    $activity->getKind() === \App\Entity\TripActivity::KIND_MEAL ? 'meal' : 'activity',
                );
            }

            if (count($dayPlaces) >= 2) {
                $points = [];
                $labels = [];
                foreach ($dayPlaces as $place) {
                    $points[] = ['lat' => $place->getLatitude(), 'lon' => $place->getLongitude()];
                    $labels[] = $place->getName();
                }
                $routes[] = new MapRoute($points, $labels, $day->getDayIndex());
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
}
