<?php

declare(strict_types=1);

namespace App\Service\Planning;

use App\Dto\TripDraft;
use App\Dto\TripDraftActivity;
use App\Entity\Activity;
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
     * M2: draft activities may reference a place (by slug) or an enrichment
     * activity (by externalId); both are validated and used for travel time
     * plausibility.
     *
     * @param list<Place>     $places
     * @param list<Activity> $activities
     *
     * @return list<string> warnings, empty when the draft is plausible
     */
    public function validate(TripDraft $draft, array $places, array $activities = []): array
    {
        $warnings = [];
        $placesBySlug = [];
        foreach ($places as $place) {
            $placesBySlug[$place->getSlug()] = $place;
        }

        $activitiesById = [];
        foreach ($activities as $activity) {
            $externalId = $activity->getExternalId();
            if ($externalId !== null) {
                $activitiesById[$externalId] = $activity;
            }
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
                $this->validateTravelTimes($day->dayIndex, $day->activities, $placesBySlug, $activitiesById),
                $this->validatePlaceReferences($day->dayIndex, $day->activities, $placesBySlug, $activitiesById),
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
     * @param array<string, Activity> $activitiesById
     *
     * @return list<string>
     */
    private function validatePlaceReferences(int $dayIndex, array $activities, array $placesBySlug, array $activitiesById): array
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

            if ($activity->activityId !== null && !isset($activitiesById[$activity->activityId])) {
                $warnings[] = sprintf(
                    'Aktivitaet "%s" an Tag %d referenziert eine unbekannte Aktivitaet ("%s").',
                    $activity->title,
                    $dayIndex,
                    $activity->activityId,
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
            $key = mb_strtolower(trim($activity->title)).'|'.($activity->placeSlug ?? '').'|'.($activity->activityId ?? '');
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
     * @param list<TripDraftActivity>  $activities
     * @param array<string, Place>     $placesBySlug
     * @param array<string, Activity>  $activitiesById
     *
     * @return list<string>
     */
    private function validateTravelTimes(int $dayIndex, array $activities, array $placesBySlug, array $activitiesById): array
    {
        $warnings = [];
        $previousLocation = null;
        $previousEnd = self::DEFAULT_ACTIVITY_END;
        $unlocatedActivityTitle = null;

        foreach ($activities as $activity) {
            $currentLocation = $this->resolveLocation($activity, $placesBySlug, $activitiesById);

            if ($currentLocation === null
                && $activity->placeSlug === null
                && $activity->activityId === null
                && $unlocatedActivityTitle === null
            ) {
                // AP-4: without geodata the travel time cannot be checked at
                // all; this must be surfaced as a warning, never silently.
                $unlocatedActivityTitle = $activity->title;
                $warnings[] = sprintf(
                    'Aktivitaet "%s" an Tag %d ist keinem bekannten Ort zugeordnet; Reisezeiten konnten dafür nicht geprüft werden.',
                    $activity->title,
                    $dayIndex,
                );
            }

            if ($currentLocation !== null && $previousLocation !== null && $currentLocation['key'] !== $previousLocation['key']) {
                $distanceKm = $this->distanceCalculator->distance(
                    $previousLocation['lat'],
                    $previousLocation['lon'],
                    $currentLocation['lat'],
                    $currentLocation['lon'],
                );
                $travelMinutes = $this->distanceCalculator->estimatedTravelMinutes($distanceKm);
                $gapMinutes = max(0, $activity->startMinutes - $previousEnd);

                if ($distanceKm > 1.0 && $gapMinutes < $travelMinutes) {
                    $warnings[] = sprintf(
                        'Die Reisezeit zwischen "%s" und "%s" an Tag %d erscheint zu kurz (ca. %d km Luftlinie).',
                        $previousLocation['name'],
                        $currentLocation['name'],
                        $dayIndex,
                        (int) round($distanceKm),
                    );
                }
            }

            $previousLocation = $currentLocation;
            $previousEnd = $activity->startMinutes + $activity->durationMinutes;
        }

        return $warnings;
    }

    /**
     * M2: a draft activity is located either via a place slug or via an
     * enrichment activity externalId.
     *
     * @param array<string, Place>    $placesBySlug
     * @param array<string, Activity> $activitiesById
     *
     * @return array{key: string, lat: float, lon: float, name: string}|null
     */
    private function resolveLocation(TripDraftActivity $activity, array $placesBySlug, array $activitiesById): ?array
    {
        if ($activity->placeSlug !== null) {
            $place = $placesBySlug[$activity->placeSlug] ?? null;

            return $place !== null
                ? ['key' => 'place:'.$place->getSlug(), 'lat' => $place->getLatitude(), 'lon' => $place->getLongitude(), 'name' => $place->getName()]
                : null;
        }

        if ($activity->activityId !== null) {
            $referenced = $activitiesById[$activity->activityId] ?? null;

            if ($referenced === null) {
                return null;
            }

            $externalId = $referenced->getExternalId();

            return $externalId !== null
                ? ['key' => 'activity:'.$externalId, 'lat' => $referenced->getLatitude(), 'lon' => $referenced->getLongitude(), 'name' => $referenced->getName()]
                : null;
        }

        return null;
    }
}
