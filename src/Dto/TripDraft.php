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
    ) {
    }
}

final class TripDraftDay
{
    /** @param list<TripDraftActivity> $activities */
    public function __construct(
        public readonly int $dayIndex,
        public readonly array $activities,
    ) {
    }
}

final class TripDraft
{
    /** @param list<TripDraftDay> $days */
    public function __construct(
        public readonly string $summary,
        public readonly array $days,
    ) {
    }
}
