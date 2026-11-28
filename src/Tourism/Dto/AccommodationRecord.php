<?php

declare(strict_types=1);

namespace App\Tourism\Dto;

/** @internal */
final readonly class AccommodationRecord
{
    public function __construct(
        public string $externalId,
        public string $name,
        public string $type,
        public float $latitude,
        public float $longitude,
        public ?string $address,
    ) {
    }
}
