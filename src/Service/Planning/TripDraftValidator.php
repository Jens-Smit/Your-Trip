<?php

declare(strict_types=1);

namespace App\Service\Planning;

use App\Dto\TripDraft;
use App\Dto\TripDraftActivity;
use App\Dto\TripPlanningRequest;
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
    public function validate(TripDraft $draft, array $places, ?TripPlanningRequest $request = null): array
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

            $warnings = array_merge($warnings, $this->validateDayContent($day->dayIndex, $day->activities, $placesBySlug));

            $warnings = array_merge($warnings, $this->validateDayTimes($day->dayIndex, $day->activities), $this->validateTravelTimes($day->dayIndex, $day->activities, $placesBySlug));
        }

        if ($request !== null && $request->startDate !== null && $request->endDate !== null
            && $request->endDate >= $request->startDate) {
            $expectedDays = (int) $request->endDate->diff($request->startDate)->format('%a') + 1;
            $actualDays = count(array_unique(array_map(static fn ($day) => $day->dayIndex, $draft->days)));

            if ($actualDays !== $expectedDays) {
                $warnings[] = sprintf(
                    'Der Entwurf enthaelt %d Tage, angefragt wurden %d Reisetage.',
                    $actualDays,
                    $expectedDays,
                );
            }
        }

        return $warnings;
    }

    /**
     * Rejects negative durations/costs, duplicates and unknown place slugs
     * instead of treating them as verified facts.
     *
     * @param list<TripDraftActivity> $activities
     * @param array<string, Place>    $placesBySlug
     *
     * @return list<string>
     */
    private function validateDayContent(int $dayIndex, array $activities, array $placesBySlug): array
    {
        $warnings = [];
        $seenTitles = [];
        $seenPlaces = [];

        foreach ($activities as $activity) {
            if ($activity->durationMinutes < 0 || $activity->startMinutes < 0) {
                $warnings[] = sprintf('Aktivitaet "%s" an Tag %d enthaelt ungueltige Zeiten.', $activity->title, $dayIndex);
            }

            if ($activity->estimatedCostMinor !== null && $activity->estimatedCostMinor < 0) {
                $warnings[] = sprintf('Aktivitaet "%s" an Tag %d enthaelt negative Kosten.', $activity->title, $dayIndex);
            }

            $titleKey = mb_strtolower(trim($activity->title));
            if (isset($seenTitles[$titleKey])) {
                $warnings[] = sprintf('Aktivitaet "%s" kommt an Tag %d mehrfach vor.', $activity->title, $dayIndex);
            }
            $seenTitles[$titleKey] = true;

            if ($activity->placeSlug !== null) {
                if (!isset($placesBySlug[$activity->placeSlug])) {
                    $warnings[] = sprintf(
                        'Aktivitaet "%s" an Tag %d verweist auf einen unbekannten Ort ("%s"); Ortsangabe ist nicht verifiziert.',
                        $activity->title,
                        $dayIndex,
                        $activity->placeSlug,
                    );
                } elseif (in_array($activity->placeSlug, $seenPlaces, true)) {
                    $warnings[] = sprintf('Ort "%s" wird an Tag %d mehrfach empfohlen.', $activity->placeSlug, $dayIndex);
                }

                $seenPlaces[] = $activity->placeSlug;
            }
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
