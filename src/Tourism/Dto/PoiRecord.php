<?php

declare(strict_types=1);

namespace App\Tourism\Dto;

/**
 * Complete OSM tag set of a point of interest. Every field is optional and
 * only set when OSM delivered it (Stufe 1: OSM-Volltags); nothing is invented.
 *
 * @internal
 */
final readonly class PoiRecord
{
    public function __construct(
        public string $externalId,
        public string $name,
        public string $category,
        public float $latitude,
        public float $longitude,
        public ?string $description = null,
        public ?string $openingHours = null,
        public ?string $website = null,
        public ?string $phone = null,
        public ?string $wikidataId = null,
        public ?string $imageUrl = null,
        public ?string $cuisine = null,
        public ?string $fee = null,
        public ?string $priceLevel = null,
    ) {
    }
}
