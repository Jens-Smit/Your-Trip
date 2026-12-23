<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\TestDestinationFactory;

/**
 * Start page and destinations page show an OpenStreetMap overview of all
 * (filtered) destinations plus a search filter; the client-side filter
 * hooks (data attributes) are rendered for the destinations page, and the
 * popular grid on the start page is capped at 12 cards.
 */
final class DestinationOverviewMapTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.7223, -9.1393);
        $entityManager->persist($destination);

        foreach (TestDestinationFactory::places($destination) as $place) {
            $entityManager->persist($place);
        }

        $entityManager->flush();
    }

    public function testHomeShowsDestinationMapWithFilterAndCappedPopularGrid(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('#destination-map')->count());
        self::assertSame(1, $crawler->filter('#destination-map-data')->count());
        self::assertSame(1, $crawler->filter('[data-destination-map-search]')->count());
        self::assertSame(1, $crawler->filter('.card-grid-4 article.destination-card')->count());

        $data = $crawler->filter('#destination-map-data')->text();
        self::assertStringContainsString('Lissabon', $data);
        self::assertStringContainsString('detailUrl', $data);
    }

    public function testHomeCapsPopularGridAtTwelveCards(): void
    {
        $entityManager = $this->entityManager();
        for ($i = 1; $i <= 15; ++$i) {
            $destination = TestDestinationFactory::destination('ziel-'.$i);
            $destination->setCoordinates(50.0 + $i, 10.0 + $i);
            $entityManager->persist($destination);
        }
        $entityManager->flush();

        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSame(12, $crawler->filter('.card-grid-4 article.destination-card')->count());
        self::assertSame(16, substr_count($crawler->filter('#destination-map-data')->text(), 'detailUrl'));
    }

    public function testDestinationsPageShowsMapAndClientSideFilterHooks(): void
    {
        $crawler = $this->client->request('GET', '/destinations');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('#destination-map')->count());
        self::assertSame(1, $crawler->filter('[data-destination-filter-query]')->count());
        self::assertSame(1, $crawler->filter('[data-destination-filter-country]')->count());
        self::assertSame(1, $crawler->filter('[data-destination-card]')->count());
        self::assertSame(1, $crawler->filter('[data-destination-count]')->count());
    }

    public function testDestinationsPageFilterMatchesMapMarkersToSearchResults(): void
    {
        $crawler = $this->client->request('GET', '/destinations', ['q' => 'Lissabon']);

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('[data-destination-card]')->count());
        self::assertStringContainsString('Lissabon', $crawler->filter('#destination-map-data')->text());

        $crawler = $this->client->request('GET', '/destinations', ['q' => 'gibtsnicht']);

        self::assertResponseIsSuccessful();
        self::assertSame(0, $crawler->filter('#destination-map')->count());
    }
}
