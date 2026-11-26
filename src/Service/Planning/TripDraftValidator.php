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
    private const float MAX_TRAVEL_SPEED_KMH = 150.0;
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

            $warnings = array_merge($warnings, $this->validateDayTimes($day->dayIndex, $day->activities), $this->validateTravelTimes($day->dayIndex, $day->activities, $placesBySlug));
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

        foreach ($activities as $activity) {
            $currentPlace = $activity->placeSlug !== null ? ($placesBySlug[$activity->placeSlug] ?? null) : null;

            if ($currentPlace !== null && $previousPlace !== null && $currentPlace !== $previousPlace) {
                $distanceKm = $this->distanceCalculator->distanceBetweenPlaces($previousPlace, $currentPlace);
                $travelMinutes = $this->distanceCalculator->estimatedTravelMinutes($distanceKm);
                $gapMinutes = max(0, $activity->startMinutes - $previousEnd);

                if ($distanceKm > 1.0 && $gapMinutes < $travelMinutes) {
                    $speedKmh = $distanceKm / max(0.25, $gapMinutes / 60.0);
                    if ($speedKmh > self::MAX_TRAVEL_SPEED_KMH) {
                        $warnings[] = sprintf(
                            'Die Reisezeit zwischen "%s" und "%s" an Tag %d erscheint zu kurz (ca. %d km Luftlinie).',
                            $previousPlace->getName(),
                            $currentPlace->getName(),
                            $dayIndex,
                            (int) round($distanceKm),
                        );
                    }
                }
            }

            $previousPlace = $currentPlace;
            $previousEnd = $activity->startMinutes + $activity->durationMinutes;
        }

        return $warnings;
    }
}
