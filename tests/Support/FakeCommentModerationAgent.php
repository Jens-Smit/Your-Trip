<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\AI\CommentModerationAgentInterface;
use App\AI\ModerationVerdict;
use App\Entity\ActivityComment;

/**
 * Deterministic moderation agent for tests: approves normal comments,
 * rejects "hass" as hate, "SPAM" as low_value and "privat" as
 * personal_data. Returns null (agent failure) for "AGENTFAIL".
 */
final class FakeCommentModerationAgent implements CommentModerationAgentInterface
{
    public function review(string $commentText, string $activityName, string $category): ?ModerationVerdict
    {
        if (str_contains($commentText, 'AGENTFAIL')) {
            return null;
        }

        if (str_contains($commentText, 'hass')) {
            return new ModerationVerdict(false, ActivityComment::REASON_HATE, 0.99);
        }

        if (str_contains($commentText, 'SPAM')) {
            return new ModerationVerdict(false, ActivityComment::REASON_LOW_VALUE, 0.9);
        }

        if (str_contains($commentText, 'privat')) {
            return new ModerationVerdict(false, ActivityComment::REASON_PERSONAL_DATA, 0.9);
        }

        return new ModerationVerdict(true, null, 0.95);
    }
}
