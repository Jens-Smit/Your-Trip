<?php

declare(strict_types=1);

namespace App\Message;

/**
 * Imports all regions and cities (destinations) of a single country as one
 * asynchronous batch.
 */
final class ImportCountryMessage
{
    public function __construct(
        public readonly string $countryIso,
    ) {
    }
}
