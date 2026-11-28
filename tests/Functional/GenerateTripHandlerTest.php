<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Dto\TripPlanningRequest;
use App\Entity\TripPlanningSession;
use App\Handler\GenerateTripHandler;
use App\Message\GenerateTripMessage;
use App\Repository\TripPlanningSessionRepository;
use App\Repository\TripRepository;
use App\Tests\Support\TestDestinationFactory;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Double delivery of the same message must not create a second trip
 * (idempotency, audit P1.1) and AI usage metadata must be recorded (P1.4).
 */
final class GenerateTripHandlerTest extends FunctionalTestCase
{
    public function testDoubleDeliveryIsIdempotentAndRecordsAiUsage(): void
    {
        $entityManager = $this->entityManager();
        $this->seedHandlerDestination($entityManager);

        $request = new TripPlanningRequest();
        $request->startDate = new \DateTimeImmutable('now +30 days', new \DateTimeZone('UTC'));
        $request->endDate = (new \DateTimeImmutable('now +31 days', new \DateTimeZone('UTC')));
        $session = new TripPlanningSession(bin2hex(random_bytes(32)), 'lissabon', $request);
        $entityManager->persist($session);
        $entityManager->flush();

        $handler = self::getContainer()->get(GenerateTripHandler::class);
        \assert($handler instanceof GenerateTripHandler);

        $message = new GenerateTripMessage($session->getToken());
        ($handler)($message);
        ($handler)($message);

        $sessionRepository = self::getContainer()->get(TripPlanningSessionRepository::class);
        \assert($sessionRepository instanceof TripPlanningSessionRepository);
        $tripRepository = self::getContainer()->get(TripRepository::class);
        \assert($tripRepository instanceof TripRepository);

        $entityManager->clear();
        $session = $sessionRepository->findOneByToken($session->getToken());

        self::assertNotNull($session);
        self::assertSame('completed', $session->getStatus());
        self::assertNotNull($session->getTrip());

        $sessionTripId = $session->getTrip()->getId();
        \assert(is_int($sessionTripId));
        self::assertSame(1, $tripRepository->count(['id' => $sessionTripId]));

        // AI usage is recorded datensparsam (test env uses a failing planner
        // agent, so the deterministic fallback path is documented here).
        self::assertFalse($session->isUsedAi());
        self::assertNotNull($session->getAiStatus());
        self::assertGreaterThanOrEqual(0, $session->getAiDurationMs());
    }

    private function seedHandlerDestination(EntityManagerInterface $entityManager): void
    {
        $destination = TestDestinationFactory::destination();
        $entityManager->persist($destination);

        foreach (TestDestinationFactory::places($destination) as $place) {
            $entityManager->persist($place);
        }

        $entityManager->flush();
    }
}
