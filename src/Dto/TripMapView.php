<?php

declare(strict_types=1);

namespace App\Dto;

/**
 * Render-ready view model for the SVG tour map. All coordinates are
 * pre-projected to the SVG view box; Twig only renders the values.
 */
final class TripMapView
{
    /**
     * @param list<MapMarker> $markers
     * @param list<MapRoute> $routes
     */
    public function __construct(
        public readonly bool $hasMarkers,
        public readonly array $markers,
        public readonly array $routes,
        public readonly int $width = 800,
        public readonly int $height = 500,
    ) {
    }
}
