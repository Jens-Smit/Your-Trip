<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AbstractController;
use App\Entity\ActivityComment;
use App\Repository\ActivityCommentRepository;
use App\Service\Social\ActivityCommentService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * SR-7/SR-8: comment moderation queue. Admins review AI verdicts and user
 * reports, can publish, reject or delete comments; every decision is an
 * override of the AI result and directly refreshes the activity ranking.
 */
#[Route('/admin/comments')]
final class CommentAdminController extends AbstractController
{
    private const int QUEUE_LIMIT = 100;

    public function __construct(
        private readonly ActivityCommentRepository $commentRepository,
        private readonly ActivityCommentService $commentService,
    ) {
    }

    #[Route('', name: 'app_admin_comments_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $status = trim((string) $request->query->get('status', ''));

        return $this->render('admin/comments/index.html.twig', [
            'comments' => $this->commentRepository->findForQueue($status !== '' ? $status : null, self::QUEUE_LIMIT),
            'status' => $status,
        ]);
    }

    #[Route('/{id}/approve', name: 'app_admin_comments_approve', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function approve(int $id, Request $request): Response
    {
        $comment = $this->requireComment($id);
        $this->assertCsrfTokenValid('admin_comment_approve_' . $id, $request->request->getString('_token'));

        $this->commentService->applyVerdict($comment, new \App\AI\ModerationVerdict(true, null, 1.0), new \DateTimeImmutable('now', new \DateTimeZone('UTC')));

        return $this->redirectToRoute('app_admin_comments_index');
    }

    #[Route('/{id}/reject', name: 'app_admin_comments_reject', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function reject(int $id, Request $request): Response
    {
        $comment = $this->requireComment($id);
        $this->assertCsrfTokenValid('admin_comment_reject_' . $id, $request->request->getString('_token'));

        $reason = trim((string) $request->request->get('reason', ''));
        if (!in_array($reason, [ActivityComment::REASON_HATE, ActivityComment::REASON_LOW_VALUE, ActivityComment::REASON_PERSONAL_DATA, ActivityComment::REASON_OFF_TOPIC], true)) {
            $reason = ActivityComment::REASON_LOW_VALUE;
        }

        $this->commentService->applyVerdict($comment, new \App\AI\ModerationVerdict(false, $reason, 1.0), new \DateTimeImmutable('now', new \DateTimeZone('UTC')));

        return $this->redirectToRoute('app_admin_comments_index');
    }

    #[Route('/{id}/delete', name: 'app_admin_comments_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {
        $comment = $this->requireComment($id);
        $this->assertCsrfTokenValid('admin_comment_delete_' . $id, $request->request->getString('_token'));

        $this->commentService->deleteComment($comment);

        return $this->redirectToRoute('app_admin_comments_index');
    }

    private function requireComment(int $id): ActivityComment
    {
        $comment = $this->commentRepository->find($id);
        if ($comment === null) {
            throw new NotFoundHttpException('Kommentar nicht gefunden.');
        }

        return $comment;
    }
}
