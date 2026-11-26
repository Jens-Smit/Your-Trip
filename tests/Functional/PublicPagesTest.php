<?php

declare(strict_types=1);

namespace App\Tests\Functional;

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
