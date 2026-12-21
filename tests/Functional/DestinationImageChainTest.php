<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\DestinationImage;
use App\Media\DestinationImageService;
use App\Media\Dto\LicensedImage;
use App\Repository\DestinationImageRepository;
use App\Repository\DestinationRepository;
use App\Tests\Support\FakeDestinationImageGateway;
use App\Tests\Support\TestDestinationFactory;

/**
 * Deterministische Bildkette (P18-Dateititel -> Geo-Suche -> Commons-
 * Kategorie -> Textsuche-Fallback) mit Galerie-Persistenz und eskalierendem
 * Negativ-Cache (1/7/30 Tage).
 */
final class DestinationImageChainTest extends FunctionalTestCase
{
    private DestinationImageService $imageService;

    protected function setUp(): void
    {
        parent::setUp();

        FakeDestinationImageGateway::reset();

        $imageService = self::getContainer()->get(DestinationImageService::class);
        \assert($imageService instanceof DestinationImageService);
        $this->imageService = $imageService;
    }

    public function testFileTitleWinsOverGeoCategoryAndTextFallback(): void
    {
        $destination = $this->createDestination();

        FakeDestinationImageGateway::$imageByFileTitle = new LicensedImage('https://p18.example/kiel.jpg', 'Bild: P18 Autor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)', 'CC BY-SA 4.0');
        FakeDestinationImageGateway::$imageByCoordinates = new LicensedImage('https://geo.example/kiel.jpg', 'Bild: Geo Autor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)', 'CC BY-SA 4.0');
        FakeDestinationImageGateway::$imageByCategory = new LicensedImage('https://cat.example/kiel.jpg', 'Bild: Cat Autor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)', 'CC BY-SA 4.0');
        FakeDestinationImageGateway::$image = new LicensedImage('https://text.example/kiel.jpg', 'Bild: Text Autor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)', 'CC BY-SA 4.0');

        $this->imageService->decorate([$destination]);

        self::assertSame('https://p18.example/kiel.jpg', $destination->getImageUrl());
        $this->assertGalleryContains($destination, 'https://p18.example/kiel.jpg');
    }

    public function testGeoSearchIsUsedWhenNoFileTitleExists(): void
    {
        $destination = $this->createDestination();

        FakeDestinationImageGateway::$imageByCoordinates = new LicensedImage('https://geo.example/kiel.jpg', 'Bild: Geo Autor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)', 'CC BY-SA 4.0');
        FakeDestinationImageGateway::$imageByCategory = new LicensedImage('https://cat.example/kiel.jpg', 'Bild: Cat Autor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)', 'CC BY-SA 4.0');

        $this->imageService->decorate([$destination]);

        self::assertSame('https://geo.example/kiel.jpg', $destination->getImageUrl());
    }

    public function testTextSearchRemainsTheLastFallback(): void
    {
        $destination = $this->createDestination();

        FakeDestinationImageGateway::$image = new LicensedImage('https://text.example/kiel.jpg', 'Bild: Text Autor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)', 'CC BY-SA 4.0');

        $this->imageService->decorate([$destination]);

        self::assertSame('https://text.example/kiel.jpg', $destination->getImageUrl());
    }

    public function testFailedLookupEscalatesRetryWindow(): void
    {
        $destination = $this->createDestination();

        $this->imageService->decorate([$destination]);

        self::assertNull($destination->getImageUrl());
        self::assertSame(1, $destination->getImageLookupAttempts());
        self::assertFalse($destination->getImageFetchedAt() === null, 'Negativ-Cache setzt Abrufdatum.');

        // Innerhalb des ersten Fensters (1 Tag) gilt der Lookup als frisch.
        $this->imageService->decorate([$destination]);
        self::assertSame(1, $destination->getImageLookupAttempts(), 'Frischer Negativ-Cache fuehrt keinen erneuten Lookup aus.');

        // Simuliert ein vergangenes Fenster: erneuter Versuch erhoeht den Zaehler.
        $destination->setImageFetchedAt((new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->modify('-2 days'));
        $this->imageService->decorate([$destination]);
        self::assertSame(2, $destination->getImageLookupAttempts());
    }

    private function createDestination(): \App\Entity\Destination
    {
        $destination = TestDestinationFactory::destination('kiel');
        $destination->setName('Kiel');
        $destination->setCoordinates(54.3213, 10.1349);
        $destination->setImageFileTitle('Kiel_hafen.jpg');
        $destination->setCommonsCategory('Category:Kiel');
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        return $destination;
    }

    private function assertGalleryContains(\App\Entity\Destination $destination, string $url): void
    {
        $repository = self::getContainer()->get(DestinationImageRepository::class);
        \assert($repository instanceof DestinationImageRepository);

        $image = $repository->findOneByUrl($destination, $url);
        self::assertNotNull($image, 'Gefundenes Bild wird in der destination_image-Galerie persistiert.');
        self::assertTrue($image->isMainImage());
        self::assertNotNull($image->getFetchedAt());
    }


    public function testImplausibleTextSearchResultIsDiscarded(): void
    {
        $destination = $this->createDestination();

        FakeDestinationImageGateway::$image = new LicensedImage(
            'https://text.example/falsch.jpg',
            'Bild: Text Autor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)',
            'CC BY-SA 4.0',
            'File:Total Anderer Ort.jpg',
        );

        $this->imageService->decorate([$destination]);

        self::assertNull($destination->getImageUrl(), 'Phase 4: Fehltreffer der Textsuche werden verworfen.');
        self::assertSame(1, $destination->getImageLookupAttempts());
    }

    public function testPlausibleTextSearchResultIsKept(): void
    {
        $destination = $this->createDestination();

        FakeDestinationImageGateway::$image = new LicensedImage(
            'https://text.example/kiel.jpg',
            'Bild: Text Autor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)',
            'CC BY-SA 4.0',
            'File:Kiel Hafen.jpg',
        );

        $this->imageService->decorate([$destination]);

        self::assertSame('https://text.example/kiel.jpg', $destination->getImageUrl());
    }
}
