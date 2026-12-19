<?php

declare(strict_types=1);

namespace App\Tourism\Dto;

/**
 * RI-6: a transit stop without timetable data. Lines are only set when the
 * source delivered them (e.g. a ref tag); nothing is invented.
 *
 * @internal
 */
final readonly class TransitStopRecord
{
    public function __construct(
        public string $externalId,
        public string $name,
        public string $category,
        public float $latitude,
        public float $longitude,
        public ?string $lines = null,
    ) {
    }
}
