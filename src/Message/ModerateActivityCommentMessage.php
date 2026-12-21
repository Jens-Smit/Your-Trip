<?php

declare(strict_types=1);

namespace App\Message;

/**
 * Triggers the AI moderation of a freshly submitted activity comment so
 * it becomes visible within minutes instead of waiting for the daily
 * stale batch.
 */
final class ModerateActivityCommentMessage
{
    public function __construct(
        public readonly int $commentId,
    ) {
    }
}
