<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\DestinationRepository;
use App\Repository\PlaceRepository;
use App\Service\Fixtures\FixtureLoader;

/**
 * AP-10: reproducible fixtures and a documented, idempotent import path
 * for destinations and places.
 */
final class FixtureLoadTest extends FunctionalTestCase
{
    public function testFixtureLoadIsIdempotent(): void
    {
        $loader = self::getContainer()->get(FixtureLoader::class);
        \assert($loader instanceof FixtureLoader);

        $first = $loader->loadFile('destinations/luebeck.json');
        self::assertSame(1, $first['created']);
        self::assertSame(0, $first['updated']);
        self::assertGreaterThan(0, $first['placesCreated']);

        $second = $loader->loadFile('destinations/luebeck.json');
        self::assertSame(0, $second['created']);
        self::assertSame(1, $second['updated']);
        self::assertSame(0, $second['placesCreated']);

        $destinationRepository = self::getContainer()->get(DestinationRepository::class);
        \assert($destinationRepository instanceof DestinationRepository);
        $placeRepository = self::getContainer()->get(PlaceRepository::class);
        \assert($placeRepository instanceof PlaceRepository);

        $destination = $destinationRepository->findOneBySlugIncludingUnpublished('luebeck');
        self::assertNotNull($destination);
        self::assertTrue($destination->isPublished());
        self::assertTrue($destination->isManualOverride());
        self::assertNotNull($destination->getDataSource(), 'Provenienz (Datenquelle/Lizenz) muss gesetzt sein.');

        self::assertCount(5, $placeRepository->findByDestination($destination));
    }

    public function testMissingFixtureFileFails(): void
    {
        $loader = self::getContainer()->get(FixtureLoader::class);
        \assert($loader instanceof FixtureLoader);

        $this->expectException(\InvalidArgumentException::class);
        $loader->loadFile('destinations/gibtsnicht.json');
    }
}
