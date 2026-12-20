<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Activity;
use App\Entity\ActivityLike;
use App\Repository\ActivityLikeRepository;
use App\Repository\ActivityRepository;
use App\Repository\DestinationLikeRepository;
use App\Repository\DestinationRepository;
use App\Service\Ranking\RankingService;

final class SocialLikeTest extends FunctionalTestCase
{
    public function testLikeToggleIncrementsAndDecrementsCounter(): void
    {
        $this->seedDestination();
        $user = $this->createUser('liker@example.com');
        $this->loginUser($user);

        $activity = $this->firstActivity();
        $id = $activity->getId();
        \assert($id !== null);

        $token = $this->csrfTokenFromForm('GET', '/activities/'.$id, 'form input[name="_token"]');
        $this->client->request('POST', '/activities/'.$id.'/like', ['_token' => $token]);
        $this->client->followRedirect();

        $entityManager = $this->entityManager();
        $entityManager->clear();
        $activity = $entityManager->find(Activity::class, $id);
        \assert($activity !== null);
        self::assertSame(1, $activity->getLikeCount());

        $likeRepository = self::getContainer()->get(ActivityLikeRepository::class);
        \assert($likeRepository instanceof ActivityLikeRepository);
        self::assertNotNull($likeRepository->findOneByActivityAndUser($activity, $user));

        $this->client->request('POST', '/activities/'.$id.'/like', ['_token' => $token]);
        $this->client->followRedirect();

        $entityManager->clear();
        $activity = $entityManager->find(Activity::class, $id);
        \assert($activity !== null);
        self::assertSame(0, $activity->getLikeCount());
        self::assertNull($likeRepository->findOneByActivityAndUser($activity, $user));
    }

    public function testLikeRequiresCsrfToken(): void
    {
        $this->seedDestination();
        $user = $this->createUser('csrf-liker@example.com');
        $this->loginUser($user);

        $activity = $this->firstActivity();
        $id = $activity->getId();
        \assert($id !== null);

        $this->client->request('POST', '/activities/'.$id.'/like');

        $entityManager = $this->entityManager();
        $entityManager->clear();
        $activity = $entityManager->find(Activity::class, $id);
        \assert($activity !== null);
        self::assertSame(0, $activity->getLikeCount());
    }

    public function testLikedActivityRanksBeforeUnliked(): void
    {
        $this->seedDestination();
        $user = $this->createUser('rank-liker@example.com');
        $this->loginUser($user);

        $entityManager = $this->entityManager();
        $activities = $entityManager->getRepository(Activity::class)->findAll();
        self::assertCount(2, $activities);

        $rankingService = self::getContainer()->get(RankingService::class);
        \assert($rankingService instanceof RankingService);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        foreach ($activities as $activity) {
            $rankingService->recomputeActivity($activity, $now);
        }
        $entityManager->flush();

        $liked = $activities[1];
        $id = $liked->getId();
        \assert($id !== null);
        $token = $this->csrfTokenFromForm('GET', '/activities/'.$id, 'form input[name="_token"]');
        $this->client->request('POST', '/activities/'.$id.'/like', ['_token' => $token]);

        $activityRepository = self::getContainer()->get(ActivityRepository::class);
        \assert($activityRepository instanceof ActivityRepository);
        $destination = $liked->getDestination();

        $ranked = $activityRepository->findByDestinationRanked($destination);
        self::assertSame($id, $ranked[0]->getId());
        self::assertSame(1, $ranked[0]->getLikeCount());
    }

    public function testDestinationLikeToggle(): void
    {
        $this->seedDestination();
        $user = $this->createUser('destination-liker@example.com');
        $this->loginUser($user);

        $destination = $this->firstActivity()->getDestination();
        $slug = $destination->getSlug();

        $token = $this->csrfTokenFromForm('GET', '/destinations/'.$slug, 'form input[name="_token"]');
        $this->client->request('POST', '/destinations/'.$slug.'/like', ['_token' => $token]);
        $this->client->followRedirect();

        $destinationLikeRepository = self::getContainer()->get(DestinationLikeRepository::class);
        \assert($destinationLikeRepository instanceof DestinationLikeRepository);
        $destinationRepository = self::getContainer()->get(DestinationRepository::class);
        \assert($destinationRepository instanceof DestinationRepository);
        $this->entityManager()->clear();
        $destination = $destinationRepository->findOneBySlug($slug);
        \assert($destination !== null);
        self::assertSame(1, $destination->getLikeCount());

        $this->client->request('POST', '/destinations/'.$slug.'/like', ['_token' => $token]);
        $this->entityManager()->clear();
        $unliked = $destinationRepository->findOneBySlug($slug);
        \assert($unliked !== null);
        self::assertSame(0, $unliked->getLikeCount());
    }

    private function firstActivity(): Activity
    {
        $repository = $this->entityManager()->getRepository(Activity::class);
        $activity = $repository->findOneBy([]);
        \assert($activity instanceof Activity);

        return $activity;
    }
}
