<?php

declare(strict_types=1);

namespace App\AI;

/**
 * Structured moderation verdict for a user comment. reason is one of the
 * ActivityComment::REASON_* constants or null when approved.
 */
final class ModerationVerdict
{
    public function __construct(
        public readonly bool $approved,
        public readonly ?string $reason,
        public readonly float $confidence,
    ) {
    }
}
