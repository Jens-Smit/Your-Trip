<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\AI\CompanionAgentInterface;

final class FakeCompanionAgent implements CompanionAgentInterface
{
    public function answer(string $question, string $tripContext): string
    {
        return 'Antwort des Reiseassistenten auf: '.$question;
    }
}
