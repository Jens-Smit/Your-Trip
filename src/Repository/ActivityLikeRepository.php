<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Activity;
use App\Entity\ActivityLike;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ActivityLike>
 */
final class ActivityLikeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ActivityLike::class);
    }

    public function findOneByActivityAndUser(Activity $activity, User $user): ?ActivityLike
    {
        return $this->findOneBy(['activity' => $activity, 'user' => $user]);
    }

    public function save(ActivityLike $like): void
    {
        $this->getEntityManager()->persist($like);
        $this->getEntityManager()->flush();
    }

    public function remove(ActivityLike $like): void
    {
        $this->getEntityManager()->remove($like);
        $this->getEntityManager()->flush();
    }

    /**
     * @param list<Activity> $activities
     *
     * @return array<int, bool> activity id => liked by user
     */
    public function findLikedActivityIds(User $user, array $activities): array
    {
        $ids = [];
        foreach ($activities as $activity) {
            \assert($activity instanceof Activity);
            if ($activity->getId() !== null) {
                $ids[] = $activity->getId();
            }
        }

        if ($ids === []) {
            return [];
        }

        $queryBuilder = $this->createQueryBuilder('l')
            ->select('IDENTITY(l.activity) AS activityId')
            ->where('l.user = :user')
            ->andWhere('l.activity IN (:ids)')
            ->setParameter('user', $user)
            ->setParameter('ids', $ids);

        /** @var list<array{activityId: int|string}> $rows */
        $rows = $queryBuilder->getQuery()->getArrayResult();

        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['activityId']] = true;
        }

        return $result;
    }
}
