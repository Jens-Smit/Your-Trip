<?php

declare(strict_types=1);

namespace App\Dto;

/** Connected straight-line segments between the places of one day. */
final class MapRoute
{
    /**
     * @param list<array{lat: float, lon: float}> $points
     * @param list<string> $labels place names along the route
     */
    public function __construct(
        public readonly array $points,
        public readonly array $labels,
        public readonly int $dayIndex,
        /** RI-7: null = Luftlinie (bisheriges Verhalten), 'ors' = echte Strecke. */
        public readonly ?string $source = null,
        public readonly ?int $distanceMeters = null,
        public readonly ?int $durationSeconds = null,
    ) {
    }
}
