<?php

declare(strict_types=1);

namespace App\Service\Social;

use App\Entity\Activity;
use App\Entity\ActivityLike;
use App\Entity\Destination;
use App\Entity\DestinationLike;
use App\Entity\User;
use App\Repository\ActivityLikeRepository;
use App\Repository\DestinationLikeRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Binary like toggle for activities and destinations. The denormalised
 * counters are updated in the same transaction as the like row so the
 * count can never drift.
 */
final class LikeService
{
    public function __construct(
        private readonly ActivityLikeRepository $activityLikeRepository,
        private readonly DestinationLikeRepository $destinationLikeRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return bool true when the activity is liked afterwards, false when
     *              the like was removed
     */
    public function toggleActivityLike(Activity $activity, User $user): bool
    {
        return $this->entityManager->wrapInTransaction(function () use ($activity, $user): bool {
            $existing = $this->activityLikeRepository->findOneByActivityAndUser($activity, $user);
            if ($existing !== null) {
                $this->entityManager->remove($existing);
                $activity->decrementLikeCount();
                $this->entityManager->flush();

                return false;
            }

            $this->entityManager->persist(new ActivityLike($activity, $user));
            $activity->incrementLikeCount();
            $this->entityManager->flush();

            return true;
        });
    }

    /**
     * @return bool true when the destination is liked afterwards, false
     *              when the like was removed
     */
    public function toggleDestinationLike(Destination $destination, User $user): bool
    {
        return $this->entityManager->wrapInTransaction(function () use ($destination, $user): bool {
            $existing = $this->destinationLikeRepository->findOneByDestinationAndUser($destination, $user);
            if ($existing !== null) {
                $this->entityManager->remove($existing);
                $destination->decrementLikeCount();
                $this->entityManager->flush();

                return false;
            }

            $this->entityManager->persist(new DestinationLike($destination, $user));
            $destination->incrementLikeCount();
            $this->entityManager->flush();

                return true;
        });
    }
}
