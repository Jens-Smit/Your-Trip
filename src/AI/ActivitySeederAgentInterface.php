<?php

declare(strict_types=1);

namespace App\AI;

interface ActivitySeederAgentInterface
{
    /**
     * M4: asks the AI for real activity suggestions for a destination.
     * Returns the raw JSON response as defined by the agent prompt.
     */
    public function generateActivitySuggestionsJson(string $prompt): string;

    /**
     * Token usage of the most recent generateActivitySuggestionsJson()
     * call, when the provider reports it (AP-3). Null before the first
     * call or for providers without usage reporting.
     *
     * @return array{prompt_tokens?: int, completion_tokens?: int, total_tokens?: int, model?: string}|null
     */
    public function lastTokenUsage(): ?array;
}
