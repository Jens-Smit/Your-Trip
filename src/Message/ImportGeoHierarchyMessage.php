<?php

declare(strict_types=1);

namespace App\Message;

/**
 * Starts the automated geographic base import for a continent: countries
 * are imported and one ImportCountryMessage per country is dispatched, so
 * the heavy work is processed in small asynchronous batches.
 */
final class ImportGeoHierarchyMessage
{
    public function __construct(
        public readonly string $continentCode,
    ) {
    }
}
