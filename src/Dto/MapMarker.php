<?php

declare(strict_types=1);

namespace App\Dto;

final class MapMarker
{
    public function __construct(
        public readonly float $lat,
        public readonly float $lon,
        public readonly string $label,
        /** one of: activity, sight, accommodation, gastronomy, meal, lodging */
        public readonly string $kind,
        public readonly ?string $note = null,
    ) {
    }
}
