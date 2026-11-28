<?php

declare(strict_types=1);

namespace App\Geo\Dto;

/** @internal */
final readonly class CityRecord
{
    public function __construct(
        public int $geonamesId,
        public string $name,
        public string $countryIso,
        public float $latitude,
        public float $longitude,
        public ?int $population,
        public ?int $admin1GeonamesId,
    ) {
    }
}
