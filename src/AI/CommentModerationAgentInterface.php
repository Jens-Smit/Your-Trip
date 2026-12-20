<?php

declare(strict_types=1);

namespace App\AI;

interface CommentModerationAgentInterface
{
    /**
     * Review a comment before publication. Must never throw on invalid
     * model output; an unusable answer is reported as null so the caller
     * keeps the comment pending.
     */
    public function review(string $commentText, string $activityName, string $category): ?ModerationVerdict;
}
