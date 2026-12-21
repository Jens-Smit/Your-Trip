<?php

declare(strict_types=1);

namespace App\Service\Social;

use App\AI\CommentModerationAgentInterface;
use App\AI\ModerationVerdict;
use App\Entity\Activity;
use App\Entity\ActivityComment;
use App\Entity\User;
use App\Repository\ActivityCommentRepository;
use App\Service\Ranking\RankingService;
use App\Security\RateLimiter;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Creation, visibility and moderation handling of activity comments.
 * Fresh comments start as pending, are checked by the AI agent and only
 * become publicly visible after approval (by the agent or an admin).
 */
final class ActivityCommentService
{
    private const int DAILY_COMMENT_LIMIT = 20;
    private const int DAILY_COMMENT_WINDOW_SECONDS = 86400;

    public function __construct(
        private readonly ActivityCommentRepository $commentRepository,
        private readonly CommentModerationAgentInterface $moderationAgent,
        private readonly RateLimiter $rateLimiter,
        private readonly RankingService $rankingService,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @throws CommentRateLimitExceededException when the daily limit is reached
     */
    public function createComment(Activity $activity, User $author, string $text): ActivityComment
    {
        $bucket = 'activity_comment.' . $author->getUserIdentifier();
        if (!$this->rateLimiter->allow($bucket, self::DAILY_COMMENT_LIMIT, self::DAILY_COMMENT_WINDOW_SECONDS)) {
            throw new CommentRateLimitExceededException();
        }

        $comment = new ActivityComment($activity, $author, $text);
        $this->commentRepository->save($comment);

        return $comment;
    }

    /**
     * Comment list visible to the given viewer: all approved comments plus
     * the viewer's own pending/rejected ones (with author hints in the
     * template, never the raw AI suspicion).
     *
     * @return list<ActivityComment>
     */
    public function visibleComments(Activity $activity, ?User $viewer): array
    {
        $comments = $this->commentRepository->findApprovedByActivity($activity);

        if ($viewer !== null) {
            foreach ($this->commentRepository->findByActivityAndAuthor($activity, $viewer) as $own) {
                if (!$own->isApproved()) {
                    $comments[] = $own;
                }
            }

            usort($comments, static fn (ActivityComment $a, ActivityComment $b): int => $b->getCreatedAt() <=> $a->getCreatedAt());
        }

        return $comments;
    }

    /**
     * Applies the AI verdict (or leaves the comment pending when the agent
     * failed) and refreshes the activity ranking so approved/rejected
     * comments immediately influence the score.
     */
    public function applyModeration(ActivityComment $comment, \DateTimeImmutable $now): ActivityComment
    {
        $verdict = $this->moderationAgent->review(
            $comment->getText(),
            $comment->getActivity()->getName(),
            $comment->getActivity()->getCategory(),
        );

        if ($verdict === null) {
            return $comment;
        }

        $this->applyVerdict($comment, $verdict, $now);

        return $comment;
    }

    public function applyVerdict(ActivityComment $comment, ModerationVerdict $verdict, \DateTimeImmutable $now): void
    {
        if ($verdict->approved) {
            $comment->approve();
        } else {
            $comment->reject($verdict->reason ?? ActivityComment::REASON_LOW_VALUE);
        }

        $comment->setModerationScore($verdict->confidence);

        // Flush vor der Neuberechnung: die Aggregat-Query muss den
        // neuen Kommentarstatus sicher sehen.
        $this->entityManager->flush();

        $this->rankingService->recomputeActivity($comment->getActivity(), $now);
        $this->entityManager->flush();
    }

    public function reportComment(ActivityComment $comment): void
    {
        $comment->incrementReportedCount();
        $this->entityManager->flush();
    }

    public function deleteComment(ActivityComment $comment): void
    {
        $activity = $comment->getActivity();
        $this->commentRepository->remove($comment);
        $this->rankingService->recomputeActivity($activity, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
    }
}
