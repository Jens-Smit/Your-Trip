<?php

declare(strict_types=1);

namespace App\Geo\Dto;

/** @internal */
final readonly class CityRecord
{
    public const string SOURCE_GEONAMES = 'geonames';
    public const string SOURCE_OPENSTREETMAP = 'openstreetmap';

    public function __construct(
        public ?int $geonamesId,
        public string $name,
        public string $countryIso,
        public float $latitude,
        public float $longitude,
        public ?int $population,
        public ?int $admin1GeonamesId,
        public string $sourceKey = self::SOURCE_GEONAMES,
    ) {
    }
}
