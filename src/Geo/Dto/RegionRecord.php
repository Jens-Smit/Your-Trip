<?php

declare(strict_types=1);

namespace App\Geo\Dto;

/** @internal */
final readonly class RegionRecord
{
    public function __construct(
        public int $geonamesId,
        public string $code,
        public string $name,
        public string $type,
        public float $latitude,
        public float $longitude,
        public ?int $parentGeonamesId,
    ) {
    }
}
