<?php

declare(strict_types=1);

namespace App\Message;

final class GenerateTripMessage
{
    public function __construct(
        public readonly string $sessionToken,
        /** Planning attempt, starting at 1; increased on every enrichment retry (M1). */
        public readonly int $attempt = 1,
    ) {
    }
}
