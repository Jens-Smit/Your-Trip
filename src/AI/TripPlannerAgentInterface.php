<?php

declare(strict_types=1);

namespace App\AI;

interface TripPlannerAgentInterface
{
    public function generatePlanJson(string $prompt): string;
}
