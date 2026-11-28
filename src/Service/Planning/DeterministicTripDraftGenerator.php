<?php

declare(strict_types=1);

namespace App\Service\Planning;

use App\Dto\TripDraft;
use App\Dto\TripDraftActivity;
use App\Dto\TripDraftDay;
use App\Dto\TripPlanningRequest;
use App\Entity\Destination;
use App\Entity\Place;

final class DeterministicTripDraftGenerator implements TripDraftGeneratorInterface
{
    private const int MAX_ACTIVITIES_PER_DAY = 4;

    public function generate(Destination $destination, TripPlanningRequest $request, array $places): TripDraft
    {
        $days = [];
        $daysCount = $request->getTripDurationDays();
        $placeIndex = 0;
        $placeCount = count($places);

        for ($dayIndex = 1; $dayIndex <= $daysCount; ++$dayIndex) {
            $activities = [];
            $startMinutes = 9 * 60;

            for ($slot = 0; $slot < self::MAX_ACTIVITIES_PER_DAY; ++$slot) {
                if ($placeCount === 0) {
                    break;
                }

                $place = $places[$placeIndex % $placeCount];
                ++$placeIndex;

                $duration = $place->getVisitDurationMinutes() ?? 90;
                $activities[] = new TripDraftActivity(
                    $place->getName(),
                    sprintf('Besuch: %s (Schaetzung, bitte Oeffnungszeiten pruefen).', $place->getName()),
                    $place->getSlug(),
                    $startMinutes,
                    $duration,
                    null,
                );

                $startMinutes += $duration + 30;
            }

            $days[] = new TripDraftDay($dayIndex, $activities);
        }

        $summary = sprintf(
            'Reiseentwurf fuer %s mit %d Tag(en) auf Basis der bekannten Orte.',
            $destination->getName(),
            $daysCount,
        );

        return new TripDraft($summary, $days, $request->getTripDurationDays(), $request->budgetTotalMinor, $request->currency);
    }
}
