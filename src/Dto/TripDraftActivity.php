<?php

declare(strict_types=1);

namespace App\Dto;

final class TripDraftActivity
{
    public function __construct(
        public readonly string $title,
        public readonly ?string $description,
        public readonly ?string $placeSlug,
        public readonly int $startMinutes,
        public readonly int $durationMinutes,
        public readonly ?int $estimatedCostMinor,
        /** M2: externalId of an enrichment activity the AI referenced. */
        public readonly ?string $activityId = null,
    ) {
    }
}
