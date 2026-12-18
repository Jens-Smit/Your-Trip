<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\DestinationRepository;
use App\Tests\Support\FakeGeoDataGateway;
use App\Geo\Dto\CityRecord;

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
        self::assertStringContainsString('GeoNames-API', $content);

        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);
        self::assertNotNull($repository->findOneBySlug('kopenhagen'), 'Destination wird on demand gespeichert.');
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
        self::assertStringContainsString('Keine Aktivit&auml;ten gefunden', (string) $this->client->getResponse()->getContent());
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
