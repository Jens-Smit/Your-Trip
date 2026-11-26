<?php

declare(strict_types=1);

namespace App\Service\Geo;

use App\Entity\Place;

final readonly class DistanceCalculator
{
    private const float EARTH_RADIUS_KM = 6371.0088;

    public function distanceBetweenPlaces(Place $a, Place $b): float
    {
        return $this->distance(
            $a->getLatitude(),
            $a->getLongitude(),
            $b->getLatitude(),
            $b->getLongitude(),
        );
    }

    public function distance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $a = sin($latDelta / 2) ** 2 + cos($latFrom) * cos($latTo) * sin($lonDelta / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_KM * $c;
    }

    /**
     * Rough estimation of travel time in minutes by car for the given
     * crow-flies distance. Used for plausibility checks only.
     */
    public function estimatedTravelMinutes(float $distanceKm): int
    {
        if ($distanceKm <= 0.0) {
            return 0;
        }

        return (int) ceil($distanceKm);
    }
}
