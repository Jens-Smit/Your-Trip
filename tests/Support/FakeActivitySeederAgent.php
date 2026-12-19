<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\AI\ActivitySeederAgentInterface;

/**
 * Test double for the AI activity seeder: returns two deterministic,
 * structurally valid suggestions so functional tests exercise the
 * seeding path without a real provider call.
 */
final class FakeActivitySeederAgent implements ActivitySeederAgentInterface
{
    public function generateActivitySuggestionsJson(string $prompt): string
    {
        return <<<'JSON'
{"activities": [{"name": "Hafenrundfahrt Luebeck", "category": "tour"}, {"name": "Wattwanderung Wismarbucht", "category": "hiking"}]}
JSON;
    }

    /** @return array{prompt_tokens: int, completion_tokens: int, total_tokens: int} */
    public function lastTokenUsage(): ?array
    {
        return ['prompt_tokens' => 20, 'completion_tokens' => 40, 'total_tokens' => 60];
    }
}
