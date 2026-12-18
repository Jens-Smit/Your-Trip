<?php

declare(strict_types=1);

namespace App\Dto;

final class MapMarker
{
    public function __construct(
        public readonly float $x,
        public readonly float $y,
        public readonly string $label,
        /** one of: activity, accommodation, gastronomy */
        public readonly string $kind,
    ) {
    }
}
