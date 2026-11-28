<?php

declare(strict_types=1);

namespace App\Tourism\Dto;

/** @internal */
final readonly class ActivityRecord
{
    public function __construct(
        public string $externalId,
        public string $name,
        public string $category,
        public float $latitude,
        public float $longitude,
    ) {
    }
}
