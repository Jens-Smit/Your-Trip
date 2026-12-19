<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\DataSource;
use App\Entity\GeoImportRun;
use App\Geo\Dto\CityRecord;
use App\Geo\Dto\CountryRecord;
use App\Geo\Dto\RegionRecord;
use App\Geo\GeoImportService;
use App\Repository\CountryRepository;
use App\Repository\DestinationRepository;
use App\Repository\RegionRepository;
use App\Tests\Support\FakeGeoDataGateway;

/**
 * Verifies the idempotent geographic import: countries, regions and city
 * destinations are created once and updated (not duplicated) on repeated
 * runs; manual records are protected.
 */
final class GeoImportServiceTest extends FunctionalTestCase
{
    private GeoImportService $importService;

    protected function setUp(): void
    {
        parent::setUp();

        FakeGeoDataGateway::reset();
        $gateway = self::getContainer()->get(FakeGeoDataGateway::class);
        \assert($gateway instanceof FakeGeoDataGateway);

        $importService = self::getContainer()->get(GeoImportService::class);
        \assert($importService instanceof GeoImportService);
        $this->importService = $importService;
    }

    public function testImportCountryCreatesHierarchyAndIsIdempotent(): void
    {
        $this->seedGermany();

        $run = new GeoImportRun(GeoImportRun::SCOPE_COUNTRY, DataSource::GEONAMES, 'DE');
        $result = $this->importService->importCountry('DE', $run);

        self::assertSame(1, $result['regions']);
        self::assertSame(2, $result['cities']);

        $destinationRepository = $this->destinationRepository();
        $luebeck = $destinationRepository->findOneBySlugIncludingUnpublished('luebeck');
        self::assertNotNull($luebeck);
        self::assertSame('Luebeck', $luebeck->getName());
        self::assertSame(53.8656, $luebeck->getLatitude());
        self::assertSame(10.6846, $luebeck->getLongitude());
        self::assertSame(216253, $luebeck->getPopulation());
        self::assertNotNull($luebeck->getCountryEntity());
        self::assertSame('DE', $luebeck->getCountryEntity()->getIsoCode());
        self::assertNotNull($luebeck->getRegion());
        self::assertSame('Schleswig-Holstein', $luebeck->getRegion()->getName());
        self::assertSame(DataSource::GEONAMES, $luebeck->getDataSource()?->getKey());

        $run2 = new GeoImportRun(GeoImportRun::SCOPE_COUNTRY, DataSource::GEONAMES, 'DE');
        $this->importService->importCountry('DE', $run2);

        $countryRepository = self::getContainer()->get(CountryRepository::class);
        \assert($countryRepository instanceof CountryRepository);
        $regionRepository = self::getContainer()->get(RegionRepository::class);
        \assert($regionRepository instanceof RegionRepository);
        self::assertSame(1, $countryRepository->count([]), 'Land darf nicht dupliziert werden.');
        self::assertSame(1, $regionRepository->count([]), 'Region darf nicht dupliziert werden.');
        self::assertSame(2, $destinationRepository->countAll(), 'Staedte dürfen nicht dupliziert werden.');
    }

    public function testRepeatedImportDoesNotOverwriteManualDestination(): void
    {
        $this->seedGermany();

        $run = new GeoImportRun(GeoImportRun::SCOPE_COUNTRY, DataSource::GEONAMES, 'DE');
        $this->importService->importCountry('DE', $run);

        $destinationRepository = $this->destinationRepository();
        $luebeck = $destinationRepository->findOneBySlugIncludingUnpublished('luebeck');
        \assert($luebeck !== null);
        $luebeck->setName('Lübeck (redaktionell)');
        $luebeck->markManualOverride();
        $this->entityManager()->flush();

        $run2 = new GeoImportRun(GeoImportRun::SCOPE_COUNTRY, DataSource::GEONAMES, 'DE');
        $this->importService->importCountry('DE', $run2);

        $this->entityManager()->clear();
        $reloaded = $destinationRepository->findOneBySlugIncludingUnpublished('luebeck');
        \assert($reloaded !== null);
        self::assertSame('Lübeck (redaktionell)', $reloaded->getName(), 'Manuelle Aenderungen dürfen nicht ueberschrieben werden.');
    }

    public function testImportCityCreatesDestinationOnDemand(): void
    {
        $city = new CityRecord(2879139, 'Luebeck', 'DE', 53.8656, 10.6846, 216253, null);
        $destination = $this->importService->importCity($city);

        self::assertSame('luebeck', $destination->getSlug());
        self::assertSame(2879139, $destination->getGeonamesId());
        self::assertNotNull($destination->getCountryEntity());
        self::assertSame('DE', $destination->getCountryEntity()->getIsoCode());
    }

    public function testImportCityWithoutGeonamesIdUsesOpenStreetMapSourceAndIsIdempotent(): void
    {
        $city = new CityRecord(
            null,
            'Kiel',
            'DE',
            54.3227085,
            10.135555,
            null,
            null,
            CityRecord::SOURCE_OPENSTREETMAP,
        );

        $first = $this->importService->importCity($city);
        $second = $this->importService->importCity($city);

        self::assertNull($first->getGeonamesId());
        self::assertSame(DataSource::OPENSTREETMAP, $first->getDataSource()?->getKey());
        self::assertSame($first->getId(), $second->getId());
        self::assertSame(1, $this->destinationRepository()->countAll());
    }

    public function testSlugCollisionWithExistingDestinationGetsSuffix(): void
    {
        $existing = \App\Tests\Support\TestDestinationFactory::destination('luebeck');
        $this->entityManager()->persist($existing);
        $this->entityManager()->flush();

        $city = new CityRecord(2879139, 'Luebeck', 'DE', 53.8656, 10.6846, 216253, null);
        $destination = $this->importService->importCity($city);

        self::assertNotSame('luebeck', $destination->getSlug());
        self::assertSame('luebeck-2', $destination->getSlug());
    }

    private function destinationRepository(): DestinationRepository
    {
        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);

        return $repository;
    }

    private function seedGermany(): void
    {
        FakeGeoDataGateway::addCountry(new CountryRecord(2921044, 'DE', 'Deutschland', 51.0, 10.0));
        FakeGeoDataGateway::addRegion('DE', new RegionRecord(32622001, '01', 'Schleswig-Holstein', 'admin1', 54.2, 9.9, null));
        FakeGeoDataGateway::addCity(new CityRecord(2879139, 'Luebeck', 'DE', 53.8656, 10.6846, 216253, 32622001));
        FakeGeoDataGateway::addCity(new CityRecord(2935521, 'Berlin', 'DE', 52.5167, 13.3833, 3426354, null));
    }
}
