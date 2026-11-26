<?php

declare(strict_types=1);

namespace App\Dto;

final class TripDraftDay
{
    /** @param list<TripDraftActivity> $activities */
    public function __construct(
        public readonly int $dayIndex,
        public readonly array $activities,
    ) {
    }
}
