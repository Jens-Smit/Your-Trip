<?php

declare(strict_types=1);

namespace App\Dto;

/**
 * KI-Vorschlag zur Anpassung eines einzelnen Reisetags. Der Vorschlag
 * wird dem Nutzer transparent angezeigt und erst nach expliziter
 * Bestätigung auf die Reise angewendet.
 */
final class TripDayProposal
{
    /**
     * @param list<TripDraftActivity> $activities
     * @param list<string>            $warnings
     */
    public function __construct(
        public readonly int $dayIndex,
        public readonly string $instruction,
        public readonly array $activities,
        public readonly array $warnings = [],
    ) {
    }
}
