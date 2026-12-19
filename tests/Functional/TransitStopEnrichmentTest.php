<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\DataSource;
use App\Entity\GeoImportRun;
use App\Repository\TransitStopRepository;
use App\Tests\Support\FakeTourismDataGateway;
use App\Tests\Support\TestDestinationFactory;
use App\Tourism\DestinationEnrichmentService;
use App\Tourism\Dto\TransitStopRecord;

/**
 * RI-6: transit stops are imported by the enrichment (no timetable data),
 * stored idempotently and are available for the map layer.
 */
final class TransitStopEnrichmentTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        FakeTourismDataGateway::reset();
    }

    public function testEnrichPersistsTransitStopsIdempotently(): void
    {
        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);
        $entityManager->persist($destination);
        $entityManager->flush();

        FakeTourismDataGateway::$transitStops = [
            new TransitStopRecord('node/101', 'Bahnhof Rossio', 'station', 38.7152, -9.1393, 'Linha Verde'),
            new TransitStopRecord('node/102', 'Haltestelle Praca', 'bus_stop', 38.7167, -9.1400),
        ];

        $enrichmentService = self::getContainer()->get(DestinationEnrichmentService::class);
        \assert($enrichmentService instanceof DestinationEnrichmentService);
        $run = new GeoImportRun(GeoImportRun::SCOPE_ENRICH, DataSource::OPENSTREETMAP, $destination->getSlug());
        $result = $enrichmentService->enrich($destination, $run, force: true);

        self::assertSame(2, $result['transit_stops']);

        $repository = self::getContainer()->get(TransitStopRepository::class);
        \assert($repository instanceof TransitStopRepository);
        $stops = $repository->findByDestinationOrderedByName($destination);
        self::assertCount(2, $stops);
        self::assertSame('Bahnhof Rossio', $stops[0]->getName());
        self::assertSame('station', $stops[0]->getCategory());
        self::assertSame('Linha Verde', $stops[0]->getLines(), 'Linieninfos nur, wenn die Quelle sie liefert.');
        self::assertNull($stops[1]->getLines(), 'Ohne gelieferte Linieninfos wird nichts erfunden.');

        $second = $enrichmentService->enrich($destination, new GeoImportRun(GeoImportRun::SCOPE_ENRICH, DataSource::OPENSTREETMAP, $destination->getSlug()), force: true);
        self::assertSame(0, $second['transit_stops'], 'Haltestellen duerfen nicht dupliziert werden.');
        self::assertCount(2, $repository->findByDestinationOrderedByName($destination));
    }
}
