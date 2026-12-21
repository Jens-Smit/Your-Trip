<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\DataSource;
use App\Entity\Destination;
use App\Entity\GeoImportRun;
use App\Repository\AccommodationRepository;
use App\Repository\ActivityRepository;
use App\Repository\DestinationRepository;
use App\Repository\PlaceRepository;
use App\Tests\Support\FakeTourismDataGateway;
use App\Tests\Support\TestDestinationFactory;
use App\Tourism\DestinationEnrichmentService;
use App\Tourism\Dto\AccommodationRecord;
use App\Tourism\Dto\ActivityRecord;
use App\Tourism\Dto\PoiRecord;

/**
 * Verifies the on-demand tourist enrichment: POIs, accommodations and
 * activities are fetched once, stored idempotently and refreshed only
 * after the freshness window (or with force).
 */
final class DestinationEnrichmentServiceTest extends FunctionalTestCase
{
    private DestinationEnrichmentService $enrichmentService;

    protected function setUp(): void
    {
        parent::setUp();

        FakeTourismDataGateway::reset();
        $gateway = self::getContainer()->get(FakeTourismDataGateway::class);
        \assert($gateway instanceof FakeTourismDataGateway);

        $enrichmentService = self::getContainer()->get(DestinationEnrichmentService::class);
        \assert($enrichmentService instanceof DestinationEnrichmentService);
        $this->enrichmentService = $enrichmentService;
    }

    public function testEnrichCreatesTouristContentAndIsIdempotent(): void
    {
        $destination = $this->seedDestinationWithCoords();
        $this->seedGatewayData();

        $run = new GeoImportRun(GeoImportRun::SCOPE_ENRICH, DataSource::OPENSTREETMAP, $destination->getSlug());
        $result = $this->enrichmentService->enrich($destination, $run);

        self::assertSame(2, $result['places']);
        self::assertSame(1, $result['accommodations']);
        self::assertSame(1, $result['activities']);
        self::assertSame(0, $result['offers']);
        self::assertSame(0, $result['transit_stops']);
        self::assertFalse($result['skipped']);
        self::assertSame(2, $result['found_pois']);
        self::assertSame(1, $result['found_accommodations']);
        self::assertSame(1, $result['found_activities']);
        self::assertSame(5, $result['requests'], 'Ein Gateway-Abruf je Kategorie.');
        self::assertSame(0, $result['updated_places']);

        $run2 = new GeoImportRun(GeoImportRun::SCOPE_ENRICH, DataSource::OPENSTREETMAP, $destination->getSlug());
        $second = $this->enrichmentService->enrich($destination, $run2, force: true);

        self::assertSame(0, $second['places'], 'POIs dürfen nicht dupliziert werden.');
        self::assertSame(0, $second['accommodations'], 'Unterkuenfte dürfen nicht dupliziert werden.');
        self::assertSame(0, $second['activities'], 'Aktivitaeten dürfen nicht dupliziert werden.');
        self::assertSame(2, $second['updated_places'], 'Bestehende Places werden aktualisiert, nicht neu angelegt.');
        self::assertSame(1, $second['updated_accommodations']);
        self::assertSame(1, $second['updated_activities']);
        self::assertSame(5, $second['requests']);

        $this->entityManager()->clear();
        $reloaded = $this->destinationRepository()->findOneBySlugIncludingUnpublished($destination->getSlug());
        \assert($reloaded !== null);

        self::assertSame(2, $this->placeRepository()->countForDestination($reloaded));
        self::assertSame(1, $this->accommodationRepository()->countForDestination($reloaded));
        self::assertSame(1, $this->activityRepository()->countForDestination($reloaded));
        self::assertNotNull($reloaded->getLastEnrichedAt());
    }

    public function testFreshDataSkipsApiCalls(): void
    {
        $destination = $this->seedDestinationWithCoords();
        $this->seedGatewayData();

        $run = new GeoImportRun(GeoImportRun::SCOPE_ENRICH, DataSource::OPENSTREETMAP, $destination->getSlug());
        $this->enrichmentService->enrich($destination, $run);

        FakeTourismDataGateway::$pois = [];
        FakeTourismDataGateway::$accommodations = [];
        FakeTourismDataGateway::$activities = [];

        $run2 = new GeoImportRun(GeoImportRun::SCOPE_ENRICH, DataSource::OPENSTREETMAP, $destination->getSlug());
        $second = $this->enrichmentService->enrich($destination, $run2);

        self::assertTrue($second['skipped'], 'Frische Daten dürfen keine API-Aufrufe ausloesen.');
        self::assertSame(2, $this->placeRepository()->countForDestination($destination));
    }

    public function testEnrichRequiresCoordinates(): void
    {
        $destination = TestDestinationFactory::destination();
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        $run = new GeoImportRun(GeoImportRun::SCOPE_ENRICH, DataSource::OPENSTREETMAP, $destination->getSlug());

        $this->expectException(\App\Exception\GeoImportException::class);
        $this->enrichmentService->enrich($destination, $run);
    }

    /**
     * Stufe 1 (OSM-Volltags): Places erhalten die von Overpass gelieferten
     * Detail-Tags; nur der Platzhaltertext bleibt, wenn OSM keine
     * Beschreibung liefert.
     */
    public function testPlaceReceivesOsmDetailTags(): void
    {
        $destination = $this->seedDestinationWithCoords();
        FakeTourismDataGateway::$pois = [
            new PoiRecord(
                'node/42',
                'Holstentor',
                'sight',
                53.8656,
                10.6846,
                'Stadttor aus dem 15. Jahrhundert.',
                'Mo-Su 10:00-18:00',
                'https://holstentor.luebeck.de/',
                '+49 451 122',
                'Q1350',
                'Holstentor.jpg',
                null,
                'yes',
                'kostenpflichtig',
            ),
            new PoiRecord('node/43', 'Ohne Tags', 'sight', 53.86, 10.68),
        ];

        $run = new GeoImportRun(GeoImportRun::SCOPE_ENRICH, DataSource::OPENSTREETMAP, $destination->getSlug());
        $this->enrichmentService->enrich($destination, $run);

        $places = $this->placeRepository()->findByDestination($destination);
        self::assertCount(2, $places);

        $holstentor = null;
        $plain = null;
        foreach ($places as $place) {
            if ($place->getName() === 'Holstentor') {
                $holstentor = $place;
            } else {
                $plain = $place;
            }
        }

        \assert($holstentor !== null && $plain !== null);

        self::assertSame('Stadttor aus dem 15. Jahrhundert.', $holstentor->getDescription());
        self::assertSame('Mo-Su 10:00-18:00', $holstentor->getOpeningHours());
        self::assertSame('https://holstentor.luebeck.de/', $holstentor->getWebsite());
        self::assertSame('+49 451 122', $holstentor->getPhone());
        self::assertSame('Q1350', $holstentor->getWikidataId());
        self::assertSame('Holstentor.jpg', $holstentor->getImageUrl());
        self::assertSame('ODbL', $holstentor->getImageLicense());
        self::assertSame('kostenpflichtig', $holstentor->getPriceLevel());

        self::assertStringContainsString('Aus OpenStreetMap importierter Ort', $plain->getDescription(), 'Ohne OSM-Beschreibung bleibt der Platzhalter.');
        self::assertNull($plain->getOpeningHours());
        self::assertNull($plain->getWikidataId());
    }

    /**
     * M3: ein Lauf ohne nutzbaren Inhalt darf das Ziel nicht als frisch
     * markieren, damit die Anreicherung wiederholt wird, statt das Ziel
     * für die gesamte TTL zu blockieren.
     */
    public function testEmptyEnrichmentDoesNotMarkDestinationFresh(): void
    {
        $destination = $this->seedDestinationWithCoords();
        // Gateway liefert keine Daten (Reset in setUp).

        $run = new GeoImportRun(GeoImportRun::SCOPE_ENRICH, DataSource::OPENSTREETMAP, $destination->getSlug());
        $result = $this->enrichmentService->enrich($destination, $run);

        self::assertSame(0, $result['places']);
        self::assertSame(0, $result['accommodations']);
        self::assertSame(0, $result['activities']);
        self::assertSame(0, $result['offers']);
        self::assertSame(0, $result['transit_stops']);
        self::assertFalse($result['skipped']);
        self::assertNull($destination->getLastEnrichedAt());
        self::assertFalse($this->enrichmentService->isFresh($destination));
    }

    private function seedDestinationWithCoords(): Destination
    {
        $destination = TestDestinationFactory::destination('luebeck');
        $destination->setName('Luebeck');
        $destination->setCoordinates(53.8656, 10.6846);
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        return $destination;
    }

    private function seedGatewayData(): void
    {
        FakeTourismDataGateway::$pois = [
            new PoiRecord('node/1', 'Holstentor', 'sight', 53.8656, 10.6846),
            new PoiRecord('node/2', 'Buddenbrookhaus', 'museum', 53.8660, 10.6860),
        ];
        FakeTourismDataGateway::$accommodations = [
            new AccommodationRecord('node/3', 'Hotel Stadtpark', 'hotel', 53.87, 10.69, 'Musterstrasse 1'),
        ];
        FakeTourismDataGateway::$activities = [
            new ActivityRecord('node/4', 'Travemuender Strandspaziergang', 'water_sports', 53.96, 10.87),
        ];
    }

    private function destinationRepository(): DestinationRepository
    {
        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);

        return $repository;
    }

    private function placeRepository(): \App\Repository\PlaceRepository
    {
        $repository = self::getContainer()->get(\App\Repository\PlaceRepository::class);
        \assert($repository instanceof \App\Repository\PlaceRepository);

        return $repository;
    }

    private function accommodationRepository(): AccommodationRepository
    {
        $repository = self::getContainer()->get(AccommodationRepository::class);
        \assert($repository instanceof AccommodationRepository);

        return $repository;
    }

    private function activityRepository(): ActivityRepository
    {
        $repository = self::getContainer()->get(ActivityRepository::class);
        \assert($repository instanceof ActivityRepository);

        return $repository;
    }
}
