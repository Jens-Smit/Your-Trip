<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\TripPlanningSessionRepository;
use App\Repository\TripRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class PurgePlanningSessionsTest extends FunctionalTestCase
{
    public function testPurgeDeletesExpiredSessionsAndUnsavedTrips(): void
    {
        $this->seedDestination();
        $user = $this->createUser('purge@example.com');
        $this->loginUser($user);

        $token = $this->planTrip();

        $sessionRepository = self::getContainer()->get(TripPlanningSessionRepository::class);
        \assert($sessionRepository instanceof TripPlanningSessionRepository);
        $session = $sessionRepository->findOneByToken($token);
        \assert($session !== null);

        $tripId = $session->getTrip()?->getId();
        self::assertNotNull($tripId);
        self::assertNull($session->getTrip()?->getUser());

        $session->setExpiresAt(new \DateTimeImmutable('-1 minute', new \DateTimeZone('UTC')));
        $sessionRepository->save($session);

        $kernel = static::createKernel();
        $kernel->boot();
        $application = new Application($kernel);
        $command = $application->find('app:planning-sessions:purge');
        $tester = new CommandTester($command);
        $tester->execute([]);

        $this->entityManager()->clear();

        self::assertSame(0, $tester->getStatusCode());
        self::assertNull($sessionRepository->findOneByToken($token));

        $tripRepository = self::getContainer()->get(TripRepository::class);
        \assert($tripRepository instanceof TripRepository);
        self::assertNull($tripRepository->find($tripId));
    }

    private function planTrip(): string
    {
        $crawler = $this->client->request('GET', '/plan/new');
        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationQuery]'] = 'Lissabon';

        $this->client->submit($form);

        $location = (string) $this->client->getResponse()->headers->get('Location');

        return (string) preg_replace('#^/plan/([a-f0-9]{64})$#', '$1', $location);
    }
}
