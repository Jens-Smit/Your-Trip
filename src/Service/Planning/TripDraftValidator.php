<?php

declare(strict_types=1);

namespace App\Service\Planning;

use App\Dto\TripDraft;
use App\Dto\TripDraftActivity;
use App\Entity\Place;
use App\Service\Geo\DistanceCalculator;

/**
 * Deterministic plausibility rules for AI-generated trip drafts
 * (see Entwicklungsplan section 8.5/8.6). Returns warnings that must be
 * shown transparently to the user.
 */
final class TripDraftValidator
{
    private const int MAX_ACTIVITIES_PER_DAY = 6;
    private const int MIN_DAY_START = 6 * 60;
    private const int MAX_DAY_END = 23 * 60 + 30;
    private const int DEFAULT_ACTIVITY_END = 0;

    public function __construct(
        private readonly DistanceCalculator $distanceCalculator,
    ) {
    }

    /**
     * @param list<Place> $places
     *
     * @return list<string> warnings, empty when the draft is plausible
     */
    public function validate(TripDraft $draft, array $places): array
    {
        $warnings = [];
        $placesBySlug = [];
        foreach ($places as $place) {
            $placesBySlug[$place->getSlug()] = $place;
        }

        $seenDayIndexes = [];
        $totalEstimatedCostMinor = 0;

        foreach ($draft->days as $day) {
            if (in_array($day->dayIndex, $seenDayIndexes, true)) {
                $warnings[] = sprintf('Tag %d kommt mehrfach vor.', $day->dayIndex);
            }
            $seenDayIndexes[] = $day->dayIndex;

            if ($day->activities === []) {
                $warnings[] = sprintf('Tag %d enthaelt keine Aktivitaeten.', $day->dayIndex);
                continue;
            }

            if (count($day->activities) > self::MAX_ACTIVITIES_PER_DAY) {
                $warnings[] = sprintf(
                    'Tag %d enthaelt untypisch viele Aktivitaeten (%d).',
                    $day->dayIndex,
                    count($day->activities),
                );
            }

            $warnings = array_merge(
                $warnings,
                $this->validateDayTimes($day->dayIndex, $day->activities),
                $this->validateTravelTimes($day->dayIndex, $day->activities, $placesBySlug),
                $this->validatePlaceReferences($day->dayIndex, $day->activities, $placesBySlug),
                $this->validateDuplicateActivities($day->dayIndex, $day->activities),
            );

            foreach ($day->activities as $activity) {
                $totalEstimatedCostMinor += $activity->estimatedCostMinor ?? 0;
            }
        }

        $warnings = array_merge($warnings, $this->validateDayCoverage($draft->dayCount(), $seenDayIndexes));
        $warnings = array_merge($warnings, $this->validateBudgetConsistency($draft->budgetTotalMinor, $draft->currency, $totalEstimatedCostMinor));

        return $warnings;
    }

    /**
     * @param list<int> $seenDayIndexes
     *
     * @return list<string>
     */
    /**
     * @param list<int> $seenDayIndexes
     *
     * @return list<string>
     */
    private function validateDayCoverage(int $requestedDurationDays, array $seenDayIndexes): array
    {
        if ($seenDayIndexes === []) {
            return [];
        }

        $warnings = [];
        $highestDayIndex = max($seenDayIndexes);
        \assert(is_int($highestDayIndex));

        if ($highestDayIndex > $requestedDurationDays) {
            $warnings[] = sprintf(
                'Der Plan enthaelt Tag %d, angefragt wurden aber nur %d Tag(e).',
                $highestDayIndex,
                $requestedDurationDays,
            );
        }

        $missingDays = array_diff(range(1, $requestedDurationDays), $seenDayIndexes);
        if ($missingDays !== []) {
            $warnings[] = sprintf(
                'Folgende angefragte Tage fehlen im Plan: %s.',
                implode(', ', $missingDays),
            );
        }

        return $warnings;
    }

    /** @return list<string> */
    private function validateBudgetConsistency(?int $budgetTotalMinor, string $currency, int $totalEstimatedCostMinor): array
    {
        if ($budgetTotalMinor !== null && $totalEstimatedCostMinor > $budgetTotalMinor) {
            return [
                sprintf(
                    'Die geschaetzten Aktivitaetskosten (%d %s) ueberschreiten das Budget (%d %s).',
                    $totalEstimatedCostMinor,
                    $currency,
                    $budgetTotalMinor,
                    $currency,
                ),
            ];
        }

        return [];
    }

    /**
     * @param list<TripDraftActivity> $activities
     * @param array<string, Place>    $placesBySlug
     *
     * @return list<string>
     */
    private function validatePlaceReferences(int $dayIndex, array $activities, array $placesBySlug): array
    {
        $warnings = [];

        foreach ($activities as $activity) {
            if ($activity->placeSlug !== null && !isset($placesBySlug[$activity->placeSlug])) {
                $warnings[] = sprintf(
                    'Aktivitaet "%s" an Tag %d referenziert einen unbekannten Ort ("%s").',
                    $activity->title,
                    $dayIndex,
                    $activity->placeSlug,
                );
            }
        }

        return $warnings;
    }

    /**
     * @param list<TripDraftActivity> $activities
     *
     * @return list<string>
     */
    private function validateDuplicateActivities(int $dayIndex, array $activities): array
    {
        $warnings = [];
        $seenActivityKeys = [];

        foreach ($activities as $activity) {
            $key = mb_strtolower(trim($activity->title)).'|'.($activity->placeSlug ?? '');
            if (in_array($key, $seenActivityKeys, true)) {
                $warnings[] = sprintf(
                    'Aktivitaet "%s" kommt an Tag %d mehrfach vor.',
                    $activity->title,
                    $dayIndex,
                );
                continue;
            }
            $seenActivityKeys[] = $key;
        }

        return $warnings;
    }

    /**
     * @param list<TripDraftActivity> $activities
     *
     * @return list<string>
     */
    private function validateDayTimes(int $dayIndex, array $activities): array
    {
        $warnings = [];
        $lastEnd = self::DEFAULT_ACTIVITY_END;

        foreach ($activities as $activity) {
            $end = $activity->startMinutes + $activity->durationMinutes;

            if ($activity->startMinutes < self::MIN_DAY_START || $end > self::MAX_DAY_END) {
                $warnings[] = sprintf(
                    'Aktivitaet "%s" an Tag %d liegt ausserhalb eines realistischen Tagesrhythmus.',
                    $activity->title,
                    $dayIndex,
                );
            }

            if ($activity->startMinutes < $lastEnd) {
                $warnings[] = sprintf(
                    'Aktivitaeten an Tag %d ueberschneiden sich zeitlich ("%s").',
                    $dayIndex,
                    $activity->title,
                );
            }

            $lastEnd = max($lastEnd, $end);
        }

        return $warnings;
    }

    /**
     * @param list<TripDraftActivity> $activities
     * @param array<string, Place>    $placesBySlug
     *
     * @return list<string>
     */
    private function validateTravelTimes(int $dayIndex, array $activities, array $placesBySlug): array
    {
        $warnings = [];
        $previousPlace = null;
        $previousEnd = self::DEFAULT_ACTIVITY_END;
        $unlocatedActivityTitle = null;

        foreach ($activities as $activity) {
            $currentPlace = $activity->placeSlug !== null ? ($placesBySlug[$activity->placeSlug] ?? null) : null;

            if ($currentPlace === null && $activity->placeSlug === null && $unlocatedActivityTitle === null) {
                // AP-4: without geodata the travel time cannot be checked at
                // all; this must be surfaced as a warning, never silently.
                $unlocatedActivityTitle = $activity->title;
                $warnings[] = sprintf(
                    'Aktivitaet "%s" an Tag %d ist keinem bekannten Ort zugeordnet; Reisezeiten konnten dafuer nicht geprueft werden.',
                    $activity->title,
                    $dayIndex,
                );
            }

            if ($currentPlace !== null && $previousPlace !== null && $currentPlace !== $previousPlace) {
                $distanceKm = $this->distanceCalculator->distanceBetweenPlaces($previousPlace, $currentPlace);
                $travelMinutes = $this->distanceCalculator->estimatedTravelMinutes($distanceKm);
                $gapMinutes = max(0, $activity->startMinutes - $previousEnd);

                if ($distanceKm > 1.0 && $gapMinutes < $travelMinutes) {
                    $warnings[] = sprintf(
                        'Die Reisezeit zwischen "%s" und "%s" an Tag %d erscheint zu kurz (ca. %d km Luftlinie).',
                        $previousPlace->getName(),
                        $currentPlace->getName(),
                        $dayIndex,
                        (int) round($distanceKm),
                    );
                }
            }

            $previousPlace = $currentPlace;
            $previousEnd = $activity->startMinutes + $activity->durationMinutes;
        }

        return $warnings;
    }
}
