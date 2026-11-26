<?php

declare(strict_types=1);

namespace App\Message;

final class GenerateTripMessage
{
    public function __construct(
        public readonly string $sessionToken,
    ) {
    }
}
