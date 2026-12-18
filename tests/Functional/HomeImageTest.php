<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\FakeDestinationImageGateway;
use App\Tests\Support\TestDestinationFactory;

/**
 * Requirement 4: the start page shows freely licensed images of the
 * destinations including their attribution; a failing image lookup
 * never breaks the page.
 */
final class HomeImageTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        FakeDestinationImageGateway::reset();
        FakeDestinationImageGateway::$image = new \App\Media\Dto\LicensedImage(
            'https://commons.test/images/Lissabon.jpg',
            'Bild: Testautor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)',
            'CC BY-SA 4.0',
        );
    }

    public function testHomeShowsLicensedImageWithAttribution(): void
    {
        $entityManager = $this->entityManager();
        $entityManager->persist(TestDestinationFactory::destination());
        $entityManager->flush();

        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('img.destination-image')->count());
        self::assertStringContainsString('commons.test/images/Lissabon.jpg', (string) $this->client->getResponse()->getContent());
        self::assertStringContainsString('CC BY-SA 4.0', (string) $this->client->getResponse()->getContent());
    }

    public function testHomeStillRendersWhenImageLookupFails(): void
    {
        FakeDestinationImageGateway::$fail = true;

        $entityManager = $this->entityManager();
        $entityManager->persist(TestDestinationFactory::destination());
        $entityManager->flush();

        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSame(0, $crawler->filter('img.destination-image')->count());
        self::assertSelectorTextContains('h2', 'Beliebte Reiseziele');
    }
}
