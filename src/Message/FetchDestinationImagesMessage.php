<?php

declare(strict_types=1);

namespace App\Message;

/**
 * Fetches a freely licensed hero image for a destination off the critical
 * path of page rendering (requirement 4): the start page only dispatches
 * this message; the worker performs the bounded, timeout-guarded lookup.
 */
final class FetchDestinationImagesMessage
{
    public function __construct(
        public readonly int $destinationId,
    ) {
    }
}
