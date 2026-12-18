<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\AI\TripPlannerAgentInterface;

/**
 * Test double for the AI trip planner: returns a structurally valid,
 * deterministic plan so functional tests exercise the mandatory AI path.
 */
final class CannedTripPlannerAgent implements TripPlannerAgentInterface
{
    public function generatePlanJson(string $prompt): string
    {
        return <<<'JSON'
{
    "summary": "KI-Entwurf fuer deine Reise",
    "days": [
        {
            "dayIndex": 1,
            "activities": [
                {
                    "title": "Altstadt erkunden",
                    "description": "Erster Tag: OWV der Stadt.",
                    "placeSlug": "torre-de-belem",
                    "startMinutes": 540,
                    "durationMinutes": 120,
                    "estimatedCostMinor": 0
                },
                {
                    "title": "Abendessen in der Stadt",
                    "description": "Empfohlenes Restaurant aus der Umgebung.",
                    "placeSlug": "alfama",
                    "startMinutes": 1140,
                    "durationMinutes": 90,
                    "estimatedCostMinor": 4500
                }
            ]
        },
        {
            "dayIndex": 2,
            "activities": [
                {
                    "title": "Ausflug und Rueckreise",
                    "description": "Zweiter Tag: OWV.",
                    "placeSlug": null,
                    "startMinutes": 600,
                    "durationMinutes": 180,
                    "estimatedCostMinor": 2000
                }
            ]
        }
    ]
}
JSON;
    }

    /** @return array{prompt_tokens: int, completion_tokens: int, total_tokens: int} */
    public function lastTokenUsage(): array
    {
        return ['prompt_tokens' => 100, 'completion_tokens' => 200, 'total_tokens' => 300];
    }
}
