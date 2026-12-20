<?php

declare(strict_types=1);

namespace App\Tourism\Dto;

/**
 * Complete OSM tag set of an accommodation. Every field is optional and only
 * set when OSM delivered it (Stufe 1: OSM-Volltags); nothing is invented.
 *
 * @internal
 */
final readonly class AccommodationRecord
{
    public function __construct(
        public string $externalId,
        public string $name,
        public string $type,
        public float $latitude,
        public float $longitude,
        public ?string $address,
        public ?string $phone = null,
        public ?string $website = null,
        public ?string $openingHours = null,
        public ?string $wikidataId = null,
    ) {
    }
}
