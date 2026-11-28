<?php

declare(strict_types=1);

namespace App\Service\Planning;

use App\AI\TripPlannerAgentInterface;
use App\Dto\TripDraft;
use App\Dto\TripDraftActivity;
use App\Dto\TripDraftDay;
use App\Dto\TripPlanningRequest;
use App\Entity\Destination;
use App\Entity\Place;

final class AiTripDraftGenerator implements TripDraftGeneratorInterface
{
    public function __construct(
        private readonly TripPlannerAgentInterface $agent,
    ) {
    }

    /**
     * @param list<Place> $places
     */
    public function generate(Destination $destination, TripPlanningRequest $request, array $places): TripDraft
    {
        $prompt = $this->buildPrompt($destination, $request, $places);
        $raw = $this->agent->generatePlanJson($prompt);
        $data = $this->decodeJson($raw);

        $summary = is_string($data['summary'] ?? null) ? $data['summary'] : '';
        $daysRaw = $data['days'] ?? null;
        if (!is_array($daysRaw)) {
            throw new InvalidTripDraftException('AI response is missing the "days" array.');
        }

        $days = [];
        foreach ($daysRaw as $dayRaw) {
            if (!is_array($dayRaw)) {
                throw new InvalidTripDraftException('AI response contains an invalid day entry.');
            }

            $dayIndex = $dayRaw['dayIndex'] ?? null;
            $activitiesRaw = $dayRaw['activities'] ?? null;
            if (!is_int($dayIndex) || $dayIndex < 1 || !is_array($activitiesRaw)) {
                throw new InvalidTripDraftException('AI response contains an invalid day structure.');
            }

            $activities = [];
            foreach ($activitiesRaw as $activityRaw) {
                $activities[] = $this->mapActivity($activityRaw);
            }

            $days[] = new TripDraftDay($dayIndex, $activities);
        }

        if ($days === []) {
            throw new InvalidTripDraftException('AI response contains no days.');
        }

        return new TripDraft($summary, $days, $request->getTripDurationDays(), $request->budgetTotalMinor, $request->currency);
    }

    /**
     * @param list<Place> $places
     */
    private function buildPrompt(Destination $destination, TripPlanningRequest $request, array $places): string
    {
        $placeLines = [];
        foreach ($places as $place) {
            $placeLines[] = sprintf(
                '- slug: %s | name: %s | category: %s | lat: %.5f | lon: %.5f | duration: %d min | price level: %s',
                $place->getSlug(),
                $place->getName(),
                $place->getCategory(),
                $place->getLatitude(),
                $place->getLongitude(),
                $place->getVisitDurationMinutes() ?? 90,
                $place->getPriceLevel() ?? 'unknown',
            );
        }

        $lines = [
            'Create a trip plan with the following requirements:',
            sprintf('Destination: %s (%s)', $destination->getName(), $destination->getCountry()),
            sprintf('Trip duration: %d day(s)', $request->getTripDurationDays()),
            sprintf('Travellers: %d adults, %d children', $request->adults, $request->children),
            sprintf('Interests: %s', implode(', ', $request->interests) ?: 'none'),
            sprintf('Mobility: %s', $request->mobility),
            sprintf('Budget: %s', $request->budgetTotalMinor !== null ? sprintf('%d %s (minor units)', $request->budgetTotalMinor, $request->currency) : 'not specified'),
            sprintf('Notes: %s', $request->notes ?? 'none'),
            'Available places (use only these):',
            ...$placeLines,
            'Respond with the JSON structure defined in your instructions.',
        ];

        return implode("\n", $lines);
    }

    /** @return array<string, mixed> */
    private function decodeJson(string $raw): array
    {
        $trimmed = trim($raw);
        $trimmed = preg_replace('/^```(?:json)?\s*/', '', $trimmed) ?? $trimmed;
        $trimmed = preg_replace('/\s*```$/', '', $trimmed) ?? $trimmed;

        try {
            $decoded = json_decode($trimmed, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new InvalidTripDraftException('AI response is not valid JSON.');
        }

        if (!is_array($decoded)) {
            throw new InvalidTripDraftException('AI response is not a JSON object.');
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /** @param mixed $activityRaw */
    private function mapActivity(mixed $activityRaw): TripDraftActivity
    {
        if (!is_array($activityRaw)) {
            throw new InvalidTripDraftException('AI response contains an invalid activity entry.');
        }

        $title = $activityRaw['title'] ?? null;
        $startMinutes = $activityRaw['startMinutes'] ?? null;
        $durationMinutes = $activityRaw['durationMinutes'] ?? null;

        if (!is_string($title) || $title === '' || !is_int($startMinutes) || !is_int($durationMinutes)) {
            throw new InvalidTripDraftException('AI response contains an incomplete activity.');
        }

        $description = $activityRaw['description'] ?? null;
        $placeSlug = $activityRaw['placeSlug'] ?? null;
        $cost = $activityRaw['estimatedCostMinor'] ?? null;

        return new TripDraftActivity(
            $title,
            is_string($description) ? $description : null,
            is_string($placeSlug) && $placeSlug !== '' ? $placeSlug : null,
            max(0, $startMinutes),
            max(0, $durationMinutes),
            is_int($cost) ? max(0, $cost) : null,
        );
    }
}
