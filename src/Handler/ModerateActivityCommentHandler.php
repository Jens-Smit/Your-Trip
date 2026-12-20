<?php

declare(strict_types=1);

namespace App\Handler;

use App\Message\ModerateActivityCommentMessage;
use App\Repository\ActivityCommentRepository;
use App\Service\Social\ActivityCommentService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Individual moderation of a fresh comment (minutes after submission).
 * A failed or unusable AI answer leaves the comment pending; the daily
 * stale batch re-checks it as a safety net.
 */
#[AsMessageHandler]
final class ModerateActivityCommentHandler
{
    public function __construct(
        private readonly ActivityCommentRepository $commentRepository,
        private readonly ActivityCommentService $commentService,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(ModerateActivityCommentMessage $message): void
    {
        $comment = $this->commentRepository->find($message->commentId);
        if ($comment === null) {
            $this->logger->warning('ModerateActivityCommentMessage for unknown comment.', ['commentId' => $message->commentId]);

            return;
        }

        if (!$comment->isPending()) {
            return;
        }

        $this->commentService->applyModeration($comment, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
    }
}
