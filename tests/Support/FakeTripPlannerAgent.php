<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\AI\TripPlannerAgentInterface;

final class FakeTripPlannerAgent implements TripPlannerAgentInterface
{
    public function __construct(
        private readonly string $response,
    ) {
    }

    public function generatePlanJson(string $prompt): string
    {
        return $this->response;
    }

    public function lastTokenUsage(): ?array
    {
        return null;
    }
}
