<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Message\GenerateTripMessage;
use App\Repository\TripPlanningSessionRepository;
use App\Repository\TripRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * AP-11: idempotency/double-delivery test for the trip generation handler
 * and queue monitoring via `app:messenger:stats`.
 */
final class MessengerStatsAndIdempotencyTest extends FunctionalTestCase
{
    public function testDoubleDeliveryCreatesExactlyOneTrip(): void
    {
        $this->seedDestination();
        $this->loginUser($this->createUser('idempotency@example.com'));

        $crawler = $this->client->request('GET', '/plan/new');
        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationQuery]'] = 'Lissabon';
        $this->client->submit($form);

        $location = (string) $this->client->getResponse()->headers->get('Location');
        $token = (string) preg_replace('#^/plan/([a-f0-9]{64})$#', '$1', $location);

        $bus = self::getContainer()->get(MessageBusInterface::class);
        \assert($bus instanceof MessageBusInterface);

        // Doppelzustellung: dieselbe Nachricht erneut verarbeiten.
        $bus->dispatch(new GenerateTripMessage($token));
        $bus->dispatch(new GenerateTripMessage($token));

        $sessionRepository = self::getContainer()->get(TripPlanningSessionRepository::class);
        \assert($sessionRepository instanceof TripPlanningSessionRepository);
        $session = $sessionRepository->findOneByToken($token);
        self::assertNotNull($session);
        self::assertSame('completed', $session->getStatus());
        self::assertNotNull($session->getTrip());

        $tripRepository = self::getContainer()->get(TripRepository::class);
        \assert($tripRepository instanceof TripRepository);
        self::assertSame(1, $tripRepository->count([]), 'Doppelzustellung darf keinen zweiten Trip erzeugen.');
    }

    public function testMessengerStatsReportsQueueCounts(): void
    {
        $connection = $this->entityManager()->getConnection();
        $connection->executeStatement(
            'CREATE TABLE IF NOT EXISTS messenger_messages (id INTEGER PRIMARY KEY, body TEXT, headers TEXT,'
            . ' queue_name VARCHAR(190), created_at TEXT, available_at TEXT, delivered_at TEXT)',
        );
        $connection->executeStatement('DELETE FROM messenger_messages');
        $connection->executeStatement("INSERT INTO messenger_messages (body, headers, queue_name, created_at, available_at) VALUES ('{}', '{}', 'default', '2026-01-01 00:00:00', '2026-01-01 00:00:00')");
        $connection->executeStatement("INSERT INTO messenger_messages (body, headers, queue_name, created_at, available_at) VALUES ('{}', '{}', 'failed', '2026-01-01 00:00:00', '2026-01-01 00:00:00')");
        $connection->executeStatement("INSERT INTO messenger_messages (body, headers, queue_name, created_at, available_at) VALUES ('{}', '{}', 'failed', '2026-01-01 00:00:00', '2026-01-01 00:00:00')");

        $kernel = static::createKernel();
        $kernel->boot();
        $application = new Application($kernel);
        $command = $application->find('app:messenger:stats');
        $tester = new CommandTester($command);
        $tester->execute([]);

        $display = $tester->getDisplay();
        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('default: 1 Nachricht(en)', $display);
        self::assertStringContainsString('failed: 2 Nachricht(en)', $display);

        $connection->executeStatement('DROP TABLE messenger_messages');
    }
}
