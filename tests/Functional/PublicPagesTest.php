<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\DestinationRepository;
use App\Tests\Support\FakeGeoDataGateway;
use App\Tests\Support\FakeTourismDataGateway;
use App\Tests\Support\TestDestinationFactory;
use App\Geo\Dto\CityRecord;
use App\Tourism\Dto\ActivityRecord;

final class PublicPagesTest extends FunctionalTestCase
{
    public function testHomePageListsSeededDestination(): void
    {
        $this->seedDestination();

        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Entdecke');
        self::assertSelectorTextContains('.card h3', 'Lissabon');
    }

    public function testDestinationIndexAndDetailPages(): void
    {
        $this->seedDestination();

        $this->client->request('GET', '/destinations');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/destinations/lissabon');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Lissabon');
        self::assertStringContainsString('Torre de Belem', (string) $this->client->getResponse()->getContent());
    }

    public function testDestinationSearchFiltersByName(): void
    {
        $this->seedDestination();

        $this->client->request('GET', '/destinations?q=lissabon');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Lissabon', (string) $this->client->getResponse()->getContent());

        FakeGeoDataGateway::reset();

        $this->client->request('GET', '/destinations?q=nirgendwo');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Kein Reiseziel gefunden', (string) $this->client->getResponse()->getContent());
    }

    public function testDestinationSearchResolvesUnknownDestinationViaApiOnDemand(): void
    {
        $this->seedDestination();
        FakeGeoDataGateway::reset();
        FakeGeoDataGateway::addCity(new CityRecord(2881268, 'Kopenhagen', 'DK', 55.6761, 12.5683, 616098, null));

        $this->client->request('GET', '/destinations?q=kopenhagen');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Kopenhagen', $content);
        self::assertStringContainsString('als Reiseziel angelegt', $content);

        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);
        self::assertNotNull($repository->findOneBySlug('kopenhagen'), 'Destination wird on demand gespeichert.');
    }

    public function testDestinationSearchNeverFailsWhenGeoNamesIsUnavailable(): void
    {
        $this->seedDestination();
        FakeGeoDataGateway::reset();
        FakeGeoDataGateway::$fail = true;

        $this->client->request('GET', '/destinations?q=nirgendwo');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Kein Reiseziel gefunden', $content);
        self::assertStringContainsString('Die Live-Suche ist derzeit nicht verfügbar', $content);
    }

    public function testDestinationDetailEnrichesActivitiesOnDemand(): void
    {
        FakeTourismDataGateway::reset();
        FakeTourismDataGateway::$activities = [
            new ActivityRecord('node/40', 'Surfen bei Costa da Caparica', 'water_sports', 38.64, -9.24),
        ];

        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);
        $entityManager->persist($destination);
        $entityManager->flush();

        $this->client->request('GET', '/destinations/lissabon');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Surfen bei Costa da Caparica', (string) $this->client->getResponse()->getContent());
    }

    public function testActivityIndexForDestinationEnrichesActivitiesOnDemand(): void
    {
        FakeTourismDataGateway::reset();
        FakeTourismDataGateway::$activities = [
            new ActivityRecord('node/41', 'Alfama-Stadtfuehrung', 'tour', 38.71, -9.13),
        ];

        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);
        $entityManager->persist($destination);
        $entityManager->flush();

        $this->client->request('GET', '/activities?destination=lissabon');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Alfama-Stadtfuehrung', (string) $this->client->getResponse()->getContent());
    }

    public function testActivityIndexForExactDestinationQueryEnrichesOnDemand(): void
    {
        FakeTourismDataGateway::reset();
        FakeTourismDataGateway::$activities = [
            new ActivityRecord('node/42', 'Alfama Bootstour', 'water_sports', 38.71, -9.13),
        ];

        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);
        $entityManager->persist($destination);
        $entityManager->flush();

        $this->client->request('GET', '/activities?q=lissabon');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Alfama Bootstour', (string) $this->client->getResponse()->getContent());
    }

    public function testActivityIndexListsAndSearchesActivities(): void
    {
        $this->seedDestination();

        $this->client->request('GET', '/activities');
        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Surfkurs Costa da Caparica', $content);

        $this->client->request('GET', '/activities?q=surf');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Surfkurs Costa da Caparica', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', '/activities?q=nirgendwo');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Keine Aktivitäten gefunden', (string) $this->client->getResponse()->getContent());
    }

    public function testDestinationDetailShowsActivities(): void
    {
        $this->seedDestination();

        $this->client->request('GET', '/destinations/lissabon');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Surfkurs Costa da Caparica', (string) $this->client->getResponse()->getContent());
    }

    public function testUnknownDestinationIsNotFound(): void
    {
        $this->seedDestination();

        $this->client->request('GET', '/destinations/atlantis');

        self::assertResponseStatusCodeSame(404);
    }

    public function testPlaceDetailPage(): void
    {
        $this->seedDestination();

        $this->client->request('GET', '/places/torre-de-belem');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Torre de Belem');
    }

    public function testLegalPage(): void
    {
        $this->client->request('GET', '/legal');

        self::assertResponseIsSuccessful();
    }
}
