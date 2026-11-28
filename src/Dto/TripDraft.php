<?php

declare(strict_types=1);

namespace App\Dto;

final class TripDraft
{
    /**
     * @param list<TripDraftDay>                                   $days
     * @param int|null $requestedDurationDays                      AP-4: number of days the user asked for
     * @param int|null $budgetTotalMinor                           AP-4: total budget in minor units, if specified
     */
    public function __construct(
        public readonly string $summary,
        public readonly array $days,
        public readonly ?int $requestedDurationDays = null,
        public readonly ?int $budgetTotalMinor = null,
        public readonly string $currency = 'EUR',
    ) {
    }

    public function dayCount(): int
    {
        return $this->requestedDurationDays ?? count($this->days);
    }
}
