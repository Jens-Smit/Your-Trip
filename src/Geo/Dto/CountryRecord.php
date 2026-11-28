<?php

declare(strict_types=1);

namespace App\Geo\Dto;

/** @internal */
final readonly class CountryRecord
{
    public function __construct(
        public int $geonamesId,
        public string $isoCode,
        public string $name,
        public float $latitude,
        public float $longitude,
    ) {
    }
}
