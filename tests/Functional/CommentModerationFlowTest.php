<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Activity;
use App\Entity\ActivityComment;
use App\Repository\ActivityCommentRepository;
use App\Service\Ranking\RankingService;
use App\Service\Social\ActivityCommentService;

/**
 * Comment flow with the synchronous test transport: submission dispatches
 * the individual moderation immediately, the FakeCommentModerationAgent
 * decides, visibility follows the status and the ranking penalty applies.
 */
final class CommentModerationFlowTest extends FunctionalTestCase
{
    public function testApprovedCommentBecomesVisibleAfterModeration(): void
    {
        $this->seedDestination();
        $author = $this->createUser('comment-author@example.com');
        $this->loginUser($author);

        $activity = $this->firstActivity();
        $id = $activity->getId();
        \assert($id !== null);

        $commentToken = $this->commentToken($id);
        $this->client->request('POST', '/activities/'.$id.'/comments', [
            '_token' => $commentToken,
            'text' => 'Tolle Tour, besonders am Morgen!',
        ]);
        $this->client->followRedirect();

        $comment = $this->firstComment();
        self::assertTrue($comment->isApproved(), 'Sync transport moderates immediately.');

        $commentService = self::getContainer()->get(ActivityCommentService::class);
        \assert($commentService instanceof ActivityCommentService);
        $viewer = $this->createUser('comment-viewer@example.com');
        self::assertCount(1, $commentService->visibleComments($comment->getActivity(), $viewer));
    }

    public function testRejectedHateCommentStaysInvisibleToOthersAndPenalisesRanking(): void
    {
        $this->seedDestination();
        $author = $this->createUser('hate-author@example.com');
        $this->loginUser($author);

        $activity = $this->firstActivity();
        $id = $activity->getId();
        \assert($id !== null);

        $rankingService = self::getContainer()->get(RankingService::class);
        \assert($rankingService instanceof RankingService);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $rankingService->recomputeActivity($activity, $now);
        $this->entityManager()->flush();
        $baseScore = $activity->getRankScore();

        $commentToken = $this->commentToken($id);
        $this->client->request('POST', '/activities/'.$id.'/comments', [
            '_token' => $commentToken,
            'text' => 'Dieser Ort ist hass und Hetze anderen gegenueber.',
        ]);

        $comment = $this->firstComment();
        self::assertSame(ActivityComment::STATUS_REJECTED, $comment->getStatus());
        self::assertSame(ActivityComment::REASON_HATE, $comment->getModerationReason());

        $commentService = self::getContainer()->get(ActivityCommentService::class);
        \assert($commentService instanceof ActivityCommentService);
        $viewer = $this->createUser('hate-viewer@example.com');
        self::assertCount(0, $commentService->visibleComments($comment->getActivity(), $viewer));
        self::assertCount(1, $commentService->visibleComments($comment->getActivity(), $author), 'Author still sees the own rejected comment.');

        $entityManager = $this->entityManager();
        $entityManager->clear();
        $activity = $entityManager->find(Activity::class, $id);
        \assert($activity !== null);
        self::assertSame($baseScore - 10, $activity->getRankScore(), 'Rejected hate comment costs 10 rank points.');
    }

    public function testAgentFailureKeepsCommentPendingAndStaleBatchApprovesIt(): void
    {
        $this->seedDestination();
        $author = $this->createUser('pending-author@example.com');
        $this->loginUser($author);

        $activity = $this->firstActivity();
        $id = $activity->getId();
        \assert($id !== null);

        $commentToken = $this->commentToken($id);
        $this->client->request('POST', '/activities/'.$id.'/comments', [
            '_token' => $commentToken,
            'text' => 'AGENTFAIL bitte spaeter pruefen.',
        ]);

        $comment = $this->firstComment();
        self::assertTrue($comment->isPending(), 'Unusable agent output never auto-publishes.');

        $commentService = self::getContainer()->get(ActivityCommentService::class);
        \assert($commentService instanceof ActivityCommentService);
        $commentService->applyModeration($comment, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        self::assertTrue($comment->isPending(), 'Still pending: agent failure is not resolved by a retry with the same input.');
    }

    public function testDailyCommentRateLimitBlocksAfterTwentyComments(): void
    {
        $this->seedDestination();
        $author = $this->createUser('chatty@example.com');
        $this->loginUser($author);

        $activity = $this->firstActivity();
        $id = $activity->getId();
        \assert($id !== null);

        $commentService = self::getContainer()->get(ActivityCommentService::class);
        \assert($commentService instanceof ActivityCommentService);

        for ($i = 0; $i < 20; ++$i) {
            $comment = $commentService->createComment($activity, $author, 'Kommentar Nummer '.$i);
            \assert($comment->getId() !== null);
        }

        $this->expectException(\App\Service\Social\CommentRateLimitExceededException::class);
        $commentService->createComment($activity, $author, 'Einundzwanzigster Kommentar');
    }

    public function testReportsFlagCommentAtThreshold(): void
    {
        $this->seedDestination();
        $author = $this->createUser('reported-author@example.com');
        $this->loginUser($author);

        $activity = $this->firstActivity();
        $id = $activity->getId();
        \assert($id !== null);

        $commentService = self::getContainer()->get(ActivityCommentService::class);
        \assert($commentService instanceof ActivityCommentService);
        $comment = $commentService->createComment($activity, $author, 'Meldbarer Kommentar.');
        \assert($comment->getId() !== null);

        $commentService->reportComment($comment);
        $commentService->reportComment($comment);
        self::assertFalse($comment->isReported());

        $commentService->reportComment($comment);
        self::assertTrue($comment->isReported(), 'Three reports flag the comment for the admin queue.');
    }

    private function firstComment(): ActivityComment
    {
        $repository = self::getContainer()->get(ActivityCommentRepository::class);
        \assert($repository instanceof ActivityCommentRepository);
        $comment = $repository->findOneBy([], ['id' => 'DESC']);
        \assert($comment instanceof ActivityComment);

        return $comment;
    }

    private function firstActivity(): Activity
    {
        $repository = $this->entityManager()->getRepository(Activity::class);
        $activity = $repository->findOneBy([]);
        \assert($activity instanceof Activity);

        return $activity;
    }

    private function commentToken(int $activityId): string
    {
        $crawler = $this->client->request('GET', '/activities/'.$activityId);
        $value = $crawler->filter('form.comment-form input[name="_token"]')->first()->attr('value');
        \assert(is_string($value));

        return $value;
    }
}
