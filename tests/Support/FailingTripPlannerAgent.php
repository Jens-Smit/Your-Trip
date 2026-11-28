<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\AI\TripPlannerAgentInterface;

final class FailingTripPlannerAgent implements TripPlannerAgentInterface
{
    public function generatePlanJson(string $prompt): string
    {
        throw new \RuntimeException('platform not available');
    }

    public function lastTokenUsage(): ?array
    {
        return null;
    }
}
