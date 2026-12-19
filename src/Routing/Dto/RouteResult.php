<?php

declare(strict_types=1);

namespace App\Routing\Dto;

/**
 * RI-5: route between two points as returned by the routing gateway.
 * Coordinates are WGS84 [latitude, longitude] pairs; no invented values:
 * distance, duration and geometry come from the provider response.
 */
final class RouteResult
{
    /**
     * @param list<array{0: float, 1: float}> $polyline
     */
    public function __construct(
        public readonly string $source,
        public readonly int $distanceMeters,
        public readonly int $durationSeconds,
        public readonly array $polyline,
    ) {
    }
}
