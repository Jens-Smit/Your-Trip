<?php

declare(strict_types=1);

namespace App\Service\Ranking;

use App\Entity\Activity;
use App\Entity\Destination;
use App\Repository\ActivityCommentRepository;
use App\Repository\ActivityRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Recomputes the denormalised ranking columns. Binding sort order across
 * all lists: likeCount DESC, rankScore DESC, name ASC. rankScore combines
 * the deterministic infoScore with a comment bonus (2 points per approved
 * comment, capped at 20) and a moderation penalty (10 per rejected hate
 * comment, 5 per otherwise rejected comment, halved every 30 days).
 */
final class RankingService
{
    private const int COMMENT_BONUS_PER_COMMENT = 2;
    private const int COMMENT_BONUS_CAP = 20;

    public function __construct(
        private readonly InfoScoreService $infoScoreService,
        private readonly ActivityCommentRepository $commentRepository,
        private readonly ActivityRepository $activityRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function recomputeActivity(Activity $activity, \DateTimeImmutable $now): void
    {
        $activity->setInfoScore($this->infoScoreService->scoreActivity($activity));

        $aggregates = $this->commentRepository->findRankingAggregates($activity, $now);
        $bonus = min(self::COMMENT_BONUS_CAP, $aggregates['approvedCount'] * self::COMMENT_BONUS_PER_COMMENT);

        $activity->setRankScore(max(0, $activity->getInfoScore() + $bonus - $aggregates['penalty']));
    }

    public function recomputeDestination(Destination $destination, \DateTimeImmutable $now): void
    {
        $destination->setInfoScore(
            $this->infoScoreService->scoreDestination($destination, $this->activityRepository->countForDestination($destination)),
        );
        $destination->setRankScore($destination->getInfoScore());
    }

    public function recomputeDestinationAndActivities(Destination $destination, \DateTimeImmutable $now): void
    {
        $this->recomputeDestination($destination, $now);

        foreach ($this->activityRepository->findByDestinationOrderedByName($destination) as $activity) {
            $this->recomputeActivity($activity, $now);
        }

        $this->entityManager->flush();
    }
}
