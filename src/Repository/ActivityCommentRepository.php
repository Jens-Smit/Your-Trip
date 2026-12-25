<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Activity;
use App\Entity\ActivityComment;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ActivityComment>
 */
final class ActivityCommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ActivityComment::class);
    }

    public function save(ActivityComment $comment): void
    {
        $this->getEntityManager()->persist($comment);
        $this->getEntityManager()->flush();
    }

    public function remove(ActivityComment $comment): void
    {
        $this->getEntityManager()->remove($comment);
        $this->getEntityManager()->flush();
    }

    /**
     * Public comment list for an activity: approved comments for everyone,
     * descending by creation date.
     *
     * @return list<ActivityComment>
     */
    public function findApprovedByActivity(Activity $activity): array
    {
        /** @var list<ActivityComment> $result */
        $result = $this->findBy(
            ['activity' => $activity, 'status' => ActivityComment::STATUS_APPROVED],
            ['createdAt' => 'DESC'],
        );

        return $result;
    }

    /**
     * Own comments regardless of status, so the author sees pending and
     * rejected items with their own hints.
     *
     * @return list<ActivityComment>
     */
    public function findByActivityAndAuthor(Activity $activity, User $author): array
    {
        /** @var list<ActivityComment> $result */
        $result = $this->findBy(
            ['activity' => $activity, 'user' => $author],
            ['createdAt' => 'DESC'],
        );

        return $result;
    }

    /**
     * Admin moderation queue: newest first, optionally limited to one
     * status (pending/reported overview).
     *
     * @return list<ActivityComment>
     */
    public function findForQueue(?string $status = null, int $limit = 100): array
    {
        $queryBuilder = $this->createQueryBuilder('c')
            ->orderBy('c.createdAt', 'DESC')
            ->setMaxResults($limit);

        if ($status !== null && $status !== '') {
            $queryBuilder->andWhere('c.status = :status')->setParameter('status', $status);
        }

        /** @var list<ActivityComment> $result */
        $result = $queryBuilder->getQuery()->getResult();

        return $result;
    }

    public function adminCountByStatus(?string $status = null): int
    {
        $queryBuilder = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)');

        if ($status !== null && $status !== '') {
            $queryBuilder->andWhere('c.status = :status')->setParameter('status', $status);
        }

        return (int) $queryBuilder->getQuery()->getSingleScalarResult();
    }

    /**
     * Safety net for failed individual moderations: pending comments older
     * than the given threshold get re-checked by the daily batch.
     *
     * @return list<ActivityComment>
     */
    public function findStalePending(\DateTimeImmutable $olderThan, int $limit = 100): array
    {
        $queryBuilder = $this->createQueryBuilder('c')
            ->where('c.status = :status')
            ->andWhere('c.createdAt < :olderThan')
            ->orderBy('c.createdAt', 'ASC')
            ->setMaxResults($limit)
            ->setParameter('status', ActivityComment::STATUS_PENDING)
            ->setParameter('olderThan', $olderThan);

        /** @var list<ActivityComment> $result */
        $result = $queryBuilder->getQuery()->getResult();

        return $result;
    }

    /**
     * Aggregates for the rank formula: approved comment count and the
     * moderation penalty contributions of rejected comments.
     *
     * @return array{approvedCount: int, penalty: int}
     */
    public function findRankingAggregates(Activity $activity, \DateTimeImmutable $now): array
    {
        $queryBuilder = $this->createQueryBuilder('c')
            ->select('c.status, c.moderationReason, c.createdAt')
            ->where('c.activity = :activity')
            ->setParameter('activity', $activity);

        /** @var list<array{status: string, moderationReason: string|null, createdAt: \DateTimeImmutable}> $rows */
        $rows = $queryBuilder->getQuery()->getArrayResult();

        $approvedCount = 0;
        $penalty = 0;
        foreach ($rows as $row) {
            if ($row['status'] === ActivityComment::STATUS_APPROVED) {
                ++$approvedCount;
            } elseif ($row['status'] === ActivityComment::STATUS_REJECTED) {
                $base = $row['moderationReason'] === ActivityComment::REASON_HATE ? 10 : 5;
                $ageDays = max(0, (int) floor(($now->getTimestamp() - $row['createdAt']->getTimestamp()) / 86400));
                // Linear decay: halved every 30 days, never below zero.
                $penalty += (int) max(0, round($base / (2 ** (int) floor($ageDays / 30))));
            }
        }

        return ['approvedCount' => $approvedCount, 'penalty' => $penalty];
    }

    /**
     * Comments whose author wants them deleted on request plus rejected
     * comments past the 90 day retention window (SR-8 removal routine).
     *
     * @return list<ActivityComment>
     */
    public function findRejectedOlderThan(\DateTimeImmutable $olderThan, int $limit = 500): array
    {
        $queryBuilder = $this->createQueryBuilder('c')
            ->where('c.status = :status')
            ->andWhere('c.moderatedAt < :olderThan')
            ->orderBy('c.moderatedAt', 'ASC')
            ->setMaxResults($limit)
            ->setParameter('status', ActivityComment::STATUS_REJECTED)
            ->setParameter('olderThan', $olderThan);

        /** @var list<ActivityComment> $result */
        $result = $queryBuilder->getQuery()->getResult();

        return $result;
    }
}
