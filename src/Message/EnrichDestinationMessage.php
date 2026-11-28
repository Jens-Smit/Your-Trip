<?php

declare(strict_types=1);

namespace App\Message;

/**
 * Enriches a destination with tourist content (POIs, accommodations,
 * activities) and matching affiliate offers.
 */
final class EnrichDestinationMessage
{
    public function __construct(
        public readonly int $destinationId,
        public readonly bool $force = false,
    ) {
    }
}
