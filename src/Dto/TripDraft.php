<?php

declare(strict_types=1);

namespace App\Dto;

final class TripDraft
{
    /** @param list<TripDraftDay> $days */
    public function __construct(
        public readonly string $summary,
        public readonly array $days,
    ) {
    }
}
