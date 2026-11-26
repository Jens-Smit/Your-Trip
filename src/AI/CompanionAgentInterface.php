<?php

declare(strict_types=1);

namespace App\AI;

interface CompanionAgentInterface
{
    public function answer(string $question, string $tripContext): string;
}
