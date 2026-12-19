<?php

declare(strict_types=1);

namespace App\Message;

/**
 * RI-7: asks the worker to (re)build the route segments of a trip outside
 * the render path. Idempotent: existing segments of a day are discarded and
 * rebuilt deterministically.
 */
final class GenerateTripRouteSegmentsMessage
{
    public function __construct(
        public readonly int $tripId,
    ) {
    }
}
