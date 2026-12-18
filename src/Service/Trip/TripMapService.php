<?php

declare(strict_types=1);

namespace App\Service\Trip;

use App\Dto\MapMarker;
use App\Dto\MapRoute;
use App\Dto\TripMapView;
use App\Entity\Accommodation;
use App\Entity\Place;
use App\Entity\Trip;
use App\Entity\TripDay;
use App\Tourism\GastronomyCategories;

/**
 * Builds the render-ready view model of the tour map (requirement 2/8):
 * markers for planned activities, accommodations and gastronomy plus
 * per-day connections between the visited places. Connections are
 * straight lines (air distance), clearly labelled as estimates - no
 * routing service is called and no route data is invented.
 */
final class TripMapService
{
    private const int WIDTH = 800;
    private const int HEIGHT = 500;
    private const int PADDING = 40;

    /**
     * @param list<Accommodation> $accommodations
     * @param list<Place> $gastronomy
     */
    public function buildMap(Trip $trip, array $accommodations, array $gastronomy): TripMapView
    {
        $markers = [];
        $routePoints = [];
        $routes = [];

        foreach ($trip->getDays() as $day) {
            \assert($day instanceof TripDay);
            $dayPlaces = [];
            foreach ($day->getActivities() as $activity) {
                $place = $activity->getPlace();
                if ($place === null) {
                    continue;
                }

                $dayPlaces[] = $place;
                $routePoints[] = [$place->getLatitude(), $place->getLongitude()];
                $markers[] = [
                    'lat' => $place->getLatitude(),
                    'lon' => $place->getLongitude(),
                    'label' => $activity->getTitle(),
                    'kind' => 'activity',
                ];
            }

            if (count($dayPlaces) >= 2) {
                $routes[] = [$day->getDayIndex(), $dayPlaces];
            }
        }

        foreach ($accommodations as $accommodation) {
            \assert($accommodation instanceof Accommodation);
            $routePoints[] = [$accommodation->getLatitude(), $accommodation->getLongitude()];
            $markers[] = [
                'lat' => $accommodation->getLatitude(),
                'lon' => $accommodation->getLongitude(),
                'label' => $accommodation->getName(),
                'kind' => 'accommodation',
            ];
        }

        foreach ($gastronomy as $place) {
            \assert($place instanceof Place);
            if (!in_array($place->getCategory(), GastronomyCategories::all(), true)) {
                continue;
            }

            $routePoints[] = [$place->getLatitude(), $place->getLongitude()];
            $markers[] = [
                'lat' => $place->getLatitude(),
                'lon' => $place->getLongitude(),
                'label' => $place->getName(),
                'kind' => 'gastronomy',
            ];
        }

        $projection = $this->projection($routePoints);

        $projectedRoutes = [];
        foreach ($routes as [$dayIndex, $dayPlaces]) {
            $points = [];
            $labels = [];
            foreach ($dayPlaces as $place) {
                $points[] = $projection($place->getLatitude(), $place->getLongitude());
                $labels[] = $place->getName();
            }
            $projectedRoutes[] = new MapRoute($points, $labels, $dayIndex);
        }

        $projectedMarkers = [];
        foreach ($markers as $marker) {
            $point = $projection($marker['lat'], $marker['lon']);
            $projectedMarkers[] = new MapMarker($point['x'], $point['y'], $marker['label'], $marker['kind']);
        }

        return new TripMapView($projectedMarkers !== [], $projectedMarkers, $projectedRoutes, self::WIDTH, self::HEIGHT);
    }

    /**
     * @param list<array{float, float}> $points lat/lon pairs
     *
     * @return callable(float, float): array{x: float, y: float}
     */
    private function projection(array $points): callable
    {
        if ($points === []) {
            return static fn (float $lat, float $lon): array => ['x' => 0.0, 'y' => 0.0];
        }

        $latitudes = [];
        $longitudes = [];
        foreach ($points as [$lat, $lon]) {
            $latitudes[] = $lat;
            $longitudes[] = $lon;
        }

        $minLat = min($latitudes);
        $maxLat = max($latitudes);
        $minLon = min($longitudes);
        $maxLon = max($longitudes);

        $spanLat = max($maxLat - $minLat, 0.0001);
        $spanLon = max($maxLon - $minLon, 0.0001);

        $scale = min((self::WIDTH - 2 * self::PADDING) / $spanLon, (self::HEIGHT - 2 * self::PADDING) / $spanLat);

        return static function (float $lat, float $lon) use ($minLat, $minLon, $scale): array {
            return [
                'x' => self::PADDING + ($lon - $minLon) * $scale,
                'y' => self::HEIGHT - self::PADDING - ($lat - $minLat) * $scale,
            ];
        };
    }
}
