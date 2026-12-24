<?php

declare(strict_types=1);

namespace App\Service\Planning;

use App\Dto\TripDraft;
use App\Dto\TripDraftActivity;
use App\Dto\TripDraftDay;
use App\Dto\TripPlanningRequest;
use App\Entity\Destination;
use App\Entity\Place;

/**
 * Deterministic fallback draft built from the known places of a destination.
 * Used when the AI limit or token budget is exhausted so the user still
 * gets a usable default plan, clearly labelled as created without AI.
 */
final class DeterministicTripDraftGenerator implements TripDraftGeneratorInterface
{
    /** Fixes the daily fallback pattern: label template, start time and duration. */
    private const array DAILY_PATTERN = [
        ['Morgens – Sehenswuerdigkeit: %s', 9 * 60, 90],
        ['Mittags – Kulinarik & Staerkung: %s', 12 * 60 + 30, 60],
        ['Nachmittags – Aktivitaet & Entdeckung: %s', 15 * 60, 120],
        ['Abends – Entspannung & Ausklang: %s', 19 * 60, 90],
    ];

    private const int ARRIVAL_START_MINUTES = 10 * 60;
    private const int ARRIVAL_DURATION_MINUTES = 60;
    private const int DEPARTURE_START_MINUTES = 17 * 60;
    private const int DEPARTURE_DURATION_MINUTES = 60;

    /**
     * @param list<Place> $places
     */
    public function generate(Destination $destination, TripPlanningRequest $request, array $places, array $activities = []): TripDraft
    {
        $days = [];
        $daysCount = $request->getTripDurationDays();
        $placeIndex = 0;
        $placeCount = count($places);

        for ($dayIndex = 1; $dayIndex <= $daysCount; ++$dayIndex) {
            $activitiesForDay = [];

            if ($placeCount > 0 && $dayIndex === 1) {
                $place = $places[$placeIndex % $placeCount];
                ++$placeIndex;
                $activitiesForDay[] = $this->patternActivity(
                    sprintf('Ankunft & erster Eindruck: %s', $place->getName()),
                    'Ankunft, einchecken und das Reiseziel auf einen ersten Streifzug kennenlernen (ohne KI geplant).',
                    $place,
                    self::ARRIVAL_START_MINUTES,
                    self::ARRIVAL_DURATION_MINUTES,
                );
            }

            foreach (self::DAILY_PATTERN as [$labelTemplate, $startMinutes, $duration]) {
                if ($placeCount === 0) {
                    break;
                }

                $place = $places[$placeIndex % $placeCount];
                ++$placeIndex;
                $activitiesForDay[] = $this->patternActivity(
                    sprintf($labelTemplate, $place->getName()),
                    sprintf('Besuch: %s (Schaetzung ohne KI, bitte Oeffnungszeiten pruefen).', $place->getName()),
                    $place,
                    $startMinutes,
                    $duration,
                );
            }

            if ($placeCount > 0 && $dayIndex === $daysCount) {
                $place = $places[$placeIndex % $placeCount];
                ++$placeIndex;
                $activitiesForDay[] = $this->patternActivity(
                    sprintf('Abreise & Abschied: %s', $place->getName()),
                    'Letzter Blick zurueck, Gepaeck aufnehmen und Heimreise antreten (ohne KI geplant).',
                    $place,
                    self::DEPARTURE_START_MINUTES,
                    self::DEPARTURE_DURATION_MINUTES,
                );
            }

            $days[] = new TripDraftDay($dayIndex, $activitiesForDay);
        }

        $summary = sprintf(
            'Reiseentwurf fuer %s mit %d Tag(en) auf Basis der bekannten Orte (ohne KI erstellt).',
            $destination->getName(),
            $daysCount,
        );

        return new TripDraft($summary, $days, $request->getTripDurationDays(), $request->budgetTotalMinor, $request->currency);
    }

    private function patternActivity(string $title, string $description, Place $place, int $startMinutes, int $duration): TripDraftActivity
    {
        return new TripDraftActivity(
            $title,
            $description,
            $place->getSlug(),
            $startMinutes,
            $duration,
            null,
        );
    }
}
