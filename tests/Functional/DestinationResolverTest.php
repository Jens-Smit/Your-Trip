<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Geo\DestinationResolver;
use App\Geo\Dto\CityRecord;
use App\Repository\DestinationRepository;
use App\Repository\GeoImportRunRepository;
use App\Tests\Support\FakeGeoDataGateway;
use App\Tests\Support\TestDestinationFactory;

/**
 * Verifies the on-demand resolution: an unknown destination (e.g. "Luebeck")
 * is found via the geo gateway, created as a destination, enriched
 * asynchronously and reused on the next request.
 */
final class DestinationResolverTest extends FunctionalTestCase
{
    private DestinationResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        FakeGeoDataGateway::reset();
        $gateway = self::getContainer()->get(FakeGeoDataGateway::class);
        \assert($gateway instanceof FakeGeoDataGateway);

        $resolver = self::getContainer()->get(DestinationResolver::class);
        \assert($resolver instanceof DestinationResolver);
        $this->resolver = $resolver;
    }

    public function testUnknownDestinationIsCreatedAndEnrichedOnDemand(): void
    {
        FakeGeoDataGateway::addCity(new CityRecord(2879139, 'Luebeck', 'DE', 53.8656, 10.6846, 216253, null));

        $destination = $this->resolver->resolve('Luebeck');

        self::assertNotNull($destination);
        self::assertSame('luebeck', $destination->getSlug());
        self::assertSame(2879139, $destination->getGeonamesId());
        self::assertSame(53.8656, $destination->getLatitude());

        $runRepository = self::getContainer()->get(GeoImportRunRepository::class);
        \assert($runRepository instanceof GeoImportRunRepository);
        $runs = $runRepository->findRecent(10);
        self::assertNotSame([], $runs, 'Anreicherung muss als asynchroner Lauf protokolliert werden.');
        self::assertSame('completed', $runs[0]->getStatus());
    }

    public function testKnownDestinationIsReusedWithoutCreation(): void
    {
        $destination = TestDestinationFactory::destination('luebeck');
        $destination->setName('Luebeck');
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        $resolved = $this->resolver->resolve('Luebeck');

        self::assertNotNull($resolved);
        self::assertSame('luebeck', $resolved->getSlug());

        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);
        self::assertSame(1, $repository->countAll(), 'Bestehende Destination darf nicht dupliziert werden.');
    }

    public function testOpenStreetMapCityWithoutGeonamesIdCanBeResolved(): void
    {
        FakeGeoDataGateway::addCity(new CityRecord(
            null,
            'Kiel',
            'DE',
            54.3227085,
            10.135555,
            null,
            null,
            CityRecord::SOURCE_OPENSTREETMAP,
        ));

        $destination = $this->resolver->resolve('Kiel');

        self::assertNotNull($destination);
        self::assertNull($destination->getGeonamesId());
        self::assertSame('openstreetmap', $destination->getDataSource()?->getKey());
        self::assertSame(54.3227085, $destination->getLatitude());
    }

    public function testUnresolvableQueryReturnsNull(): void
    {
        self::assertNull($this->resolver->resolve('Nirgendwo'));
    }

    public function testUmlautVariantResolvesToSameDestination(): void
    {
        $destination = TestDestinationFactory::destination('muenchen');
        $destination->setName('München');
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        $resolved = $this->resolver->resolve('Muenchen');

        self::assertNotNull($resolved);
        self::assertSame('muenchen', $resolved->getSlug());
        self::assertSame('München', $resolved->getName());
    }

    public function testAsciiVariantResolvesToUmlautDestination(): void
    {
        $destination = TestDestinationFactory::destination('koeln');
        $destination->setName('Koeln');
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        $resolved = $this->resolver->resolve('Köln');

        self::assertNotNull($resolved);
        self::assertSame('koeln', $resolved->getSlug());
    }
}
