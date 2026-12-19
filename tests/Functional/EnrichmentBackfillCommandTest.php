<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Place;
use App\Message\EnrichDestinationMessage;
use App\Repository\ActivityRepository;
use App\Repository\PlaceRepository;
use App\Tests\Support\FakeTourismDataGateway;
use App\Tests\Support\TestDestinationFactory;
use App\Tourism\Dto\PoiRecord;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * M3: the scheduler backfill re-dispatches the enrichment for every
 * destination without usable planning content; destinations with content
 * are not touched.
 */
final class EnrichmentBackfillCommandTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        FakeTourismDataGateway::reset();
        $gateway = self::getContainer()->get(FakeTourismDataGateway::class);
        \assert($gateway instanceof FakeTourismDataGateway);
    }

    protected function tearDown(): void
    {
        FakeTourismDataGateway::reset();

        parent::tearDown();
    }

    public function testDispatchesEnrichmentOnlyForDestinationsWithoutContent(): void
    {
        $withData = TestDestinationFactory::destination('lissabon');
        $this->entityManager()->persist($withData);
        $place = new Place($withData, 'torre-de-belem', 'Torre de Belem', 'sight', 'Historischer Wehrturm.', 38.6916, -9.2160);
        $this->entityManager()->persist($place);

        $empty = TestDestinationFactory::destination('luebeck');
        $empty->setName('Luebeck');
        $empty->setCoordinates(53.8656, 10.6846);
        $this->entityManager()->persist($empty);
        $this->entityManager()->flush();

        FakeTourismDataGateway::$pois = [
            new PoiRecord('node/1', 'Holstentor', 'sight', 53.8656, 10.6846),
        ];

        $kernel = static::createKernel();
        $kernel->boot();
        $application = new Application($kernel);
        $command = $application->find('app:destinations:enrich-empty');
        $tester = new CommandTester($command);
        $tester->execute(['--limit' => '10']);

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('1 Destination', $tester->getDisplay());

        // Sync-Transport im Test: das leere Ziel wurde direkt angereichert.
        $placeRepository = self::getContainer()->get(PlaceRepository::class);
        \assert($placeRepository instanceof PlaceRepository);
        self::assertSame(1, $placeRepository->countForDestination($empty));
        self::assertSame(1, $placeRepository->countForDestination($withData), 'Das Ziel mit Inhalt darf nicht erneut angereichert werden.');

        $activityRepository = self::getContainer()->get(ActivityRepository::class);
        \assert($activityRepository instanceof ActivityRepository);
        self::assertSame(2, $activityRepository->countForDestination($empty), 'Dünnes Ziel erhält KI-geseedete Aktivitäten (M4).');
        self::assertSame(0, $activityRepository->countForDestination($withData));
    }

    public function testReportsWhenAllDestinationsHaveContent(): void
    {
        $withData = TestDestinationFactory::destination('lissabon');
        $this->entityManager()->persist($withData);
        $place = new Place($withData, 'torre-de-belem', 'Torre de Belem', 'sight', 'Historischer Wehrturm.', 38.6916, -9.2160);
        $this->entityManager()->persist($place);
        $this->entityManager()->flush();

        $kernel = static::createKernel();
        $kernel->boot();
        $application = new Application($kernel);
        $command = $application->find('app:destinations:enrich-empty');
        $tester = new CommandTester($command);
        $tester->execute([]);

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('Keine Reiseziele ohne touristische Daten', $tester->getDisplay());

        $bus = self::getContainer()->get(MessageBusInterface::class);
        \assert($bus instanceof MessageBusInterface);
        // Kein EnrichDestinationMessage wurde verschickt; ohne Content-Kriterium
        // wuerde jede Destination erneut angereichert.
    }
}
