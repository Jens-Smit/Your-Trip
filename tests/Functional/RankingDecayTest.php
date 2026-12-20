<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Activity;
use App\Entity\ActivityComment;
use App\Repository\ActivityCommentRepository;
use App\Service\Ranking\RankingService;

final class RankingDecayTest extends FunctionalTestCase
{
    public function testModerationPenaltyHalvesEveryThirtyDays(): void
    {
        $this->seedDestination();
        $author = $this->createUser('decay@example.com');

        $entityManager = $this->entityManager();
        $activity = $entityManager->getRepository(Activity::class)->findOneBy([]);
        \assert($activity instanceof Activity);

        $fresh = new ActivityComment($activity, $author, 'Frischer Hass-Kommentar.');
        $fresh->reject(ActivityComment::REASON_HATE);
        $entityManager->persist($fresh);

        $old = new ActivityComment($activity, $author, 'Alter Hass-Kommentar.');
        $old->reject(ActivityComment::REASON_HATE);
        $reflection = new \ReflectionProperty(ActivityComment::class, 'createdAt');
        $reflection->setValue($old, new \DateTimeImmutable('-35 days', new \DateTimeZone('UTC')));
        $entityManager->persist($old);

        $lowValue = new ActivityComment($activity, $author, 'Alter Spam.');
        $lowValue->reject(ActivityComment::REASON_LOW_VALUE);
        $reflection->setValue($lowValue, new \DateTimeImmutable('-65 days', new \DateTimeZone('UTC')));
        $entityManager->persist($lowValue);

        $approved = new ActivityComment($activity, $author, 'Genehmigter Kommentar.');
        $approved->approve();
        $entityManager->persist($approved);

        $entityManager->flush();

        $repo = self::getContainer()->get(ActivityCommentRepository::class);
        \assert($repo instanceof ActivityCommentRepository);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        // Fresh hate: 10, hate at 35 days halved once: 5,
        // low_value at 65 days halved twice: round(5/4) = 1.
        $aggregates = $repo->findRankingAggregates($activity, $now);
        self::assertSame(1, $aggregates['approvedCount']);
        self::assertSame(16, $aggregates['penalty']);

        $rankingService = self::getContainer()->get(RankingService::class);
        \assert($rankingService instanceof RankingService);
        $rankingService->recomputeActivity($activity, $now);

        // Minimal fixture activity: infoScore 10, bonus 2, penalty 16
        // => 10 + 2 - 16 = -4, clamped at 0.
        self::assertSame(10, $activity->getInfoScore());
        self::assertSame(0, $activity->getRankScore());
    }
}
