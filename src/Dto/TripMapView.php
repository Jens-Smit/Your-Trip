<?php

declare(strict_types=1);

namespace App\Dto;

/**
 * View model for the OpenStreetMap-based tour map (Leaflet). The map is
 * always rendered: without markers it is centered on the destination,
 * with markers it fits the bounds of all points.
 */
final class TripMapView
{
    /**
     * @param list<MapMarker>   $markers
     * @param list<MapRoute>    $routes
     * @param list<MapMarker>   $transitStops RI-6: eigene Ebene, standardmaessig ausgeblendet
     */
    public function __construct(
        public readonly array $markers,
        public readonly array $routes,
        public readonly ?float $centerLat = null,
        public readonly ?float $centerLon = null,
        public readonly string $destinationName = '',
        public readonly array $transitStops = [],
    ) {
    }

    public function hasTransitStops(): bool
    {
        return $this->transitStops !== [];
    }

    /** RI-7: true, sobald mind. ein Tag echte Routing-Daten besitzt. */
    public function hasRoutedRoutes(): bool
    {
        foreach ($this->routes as $route) {
            if ($route->source !== null) {
                return true;
            }
        }

        return false;
    }

    public function hasMarkers(): bool
    {
        return $this->markers !== [];
    }

    public function hasCenter(): bool
    {
        return $this->centerLat !== null && $this->centerLon !== null;
    }
}
