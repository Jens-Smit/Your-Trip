<?php

declare(strict_types=1);

namespace App\AI;

interface TripPlannerAgentInterface
{
    public function generatePlanJson(string $prompt): string;

    /**
     * Token usage of the most recent generatePlanJson() call, when the
     * provider reports it (AP-3). Null before the first call or for
     * providers without usage reporting.
     *
     * @return array{prompt_tokens?: int, completion_tokens?: int, total_tokens?: int, model?: string}|null
     */
    public function lastTokenUsage(): ?array;
}
