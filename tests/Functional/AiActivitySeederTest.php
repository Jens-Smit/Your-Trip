<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Activity;
use App\Message\EnrichDestinationMessage;
use App\Repository\ActivityRepository;
use App\Repository\GeoImportRunRepository;
use App\Tests\Support\FakeTourismDataGateway;
use App\Tests\Support\TestDestinationFactory;
use App\Tourism\AiActivitySeeder;
use App\Tourism\Dto\ActivityRecord;
use App\Tourism\Dto\PoiRecord;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * M4: AI activity seeding for thin destinations. Suggestions are stored
 * transparently under the "ai_seeded" data source and are deduplicated by
 * name so repeated runs never create duplicates.
 */
final class AiActivitySeederTest extends FunctionalTestCase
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

    public function testSeedsUpToTheMinimumAndIsIdempotent(): void
    {
        $destination = $this->seedDestinationWithOneActivity();

        $seeder = self::getContainer()->get(AiActivitySeeder::class);
        \assert($seeder instanceof AiActivitySeeder);

        self::assertSame(2, $seeder->seed($destination, 3));

        $activityRepository = self::getContainer()->get(ActivityRepository::class);
        \assert($activityRepository instanceof ActivityRepository);
        self::assertSame(3, $activityRepository->countForDestination($destination));

        $seeded = array_values(array_filter(
            $activityRepository->findByDestinationOrderedByName($destination),
            static fn (Activity $activity): bool => $activity->getDataSource() !== null
                && $activity->getDataSource()->getKey() === 'ai_seeded',
        ));
        self::assertCount(2, $seeded);
        foreach ($seeded as $activity) {
            self::assertStringStartsWith('ai/', (string) $activity->getExternalId());
            self::assertSame(53.8656, $activity->getLatitude(), 'Geseedete Aktivitaeten liegen grob am Zielort.');
        }

        // Erneutes Seeding erzeugt keine Duplikate (Namen sind bereits vorhanden).
        self::assertSame(0, $seeder->seed($destination, 3));
        self::assertSame(3, $activityRepository->countForDestination($destination));
    }

    public function testEnrichmentRunSeedsActivitiesForThinDestinations(): void
    {
        $destination = TestDestinationFactory::destination('luebeck');
        $destination->setName('Luebeck');
        $destination->setCoordinates(53.8656, 10.6846);
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        FakeTourismDataGateway::$pois = [
            new PoiRecord('node/1', 'Holstentor', 'sight', 53.8656, 10.6846),
        ];
        FakeTourismDataGateway::$activities = [
            new ActivityRecord('node/2', 'Travemuender Strandspaziergang', 'water_sports', 53.96, 10.87),
        ];

        $bus = self::getContainer()->get(MessageBusInterface::class);
        \assert($bus instanceof MessageBusInterface);
        $bus->dispatch(new EnrichDestinationMessage((int) $destination->getId()));

        $runRepository = self::getContainer()->get(GeoImportRunRepository::class);
        \assert($runRepository instanceof GeoImportRunRepository);
        $runs = $runRepository->findRecent(10);
        self::assertNotSame([], $runs);
        self::assertSame('completed', $runs[0]->getStatus());

        $detail = $runs[0]->getDetail();
        self::assertIsArray($detail);
        self::assertSame(2, $detail['seeded_activities'] ?? null, 'Der Lauf protokolliert die Anzahl geseedeter Aktivitaeten.');

        $activityRepository = self::getContainer()->get(ActivityRepository::class);
        \assert($activityRepository instanceof ActivityRepository);
        self::assertSame(3, $activityRepository->countForDestination($destination));
    }

    private function seedDestinationWithOneActivity(): \App\Entity\Destination
    {
        $destination = TestDestinationFactory::destination('luebeck');
        $destination->setName('Luebeck');
        $destination->setCoordinates(53.8656, 10.6846);
        $this->entityManager()->persist($destination);

        $existing = new Activity($destination, 'Travemuender Strandspaziergang', Activity::CATEGORY_WATER_SPORTS, 53.96, 10.87, 'node/2');
        $this->entityManager()->persist($existing);
        $this->entityManager()->flush();

        return $destination;
    }
}
