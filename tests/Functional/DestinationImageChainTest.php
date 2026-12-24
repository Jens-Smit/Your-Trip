<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\DestinationImage;
use App\Entity\Place;
use App\Media\DestinationImageService;
use App\Media\Dto\LicensedImage;
use App\Repository\DestinationImageRepository;
use App\Repository\DestinationRepository;
use App\Tests\Support\FakeDestinationImageGateway;
use App\Tests\Support\FakeWikidataGateway;
use App\Tests\Support\TestDestinationFactory;
use App\Wiki\Dto\WikidataFacts;

/**
 * Deterministische Bildkette (Flagship-Place-P18 -> P18-Dateititel der
 * Destination -> Geo-Suche -> Commons-Kategorie -> Textsuche-Fallback)
 * mit Galerie-Persistenz und eskalierendem Negativ-Cache (1/7/30 Tage).
 * Manuell gepflegte Titelbilder (manualOverride) ueberschreibt der
 * Backfill nie.
 */
final class DestinationImageChainTest extends FunctionalTestCase
{
    private DestinationImageService $imageService;

    protected function setUp(): void
    {
        parent::setUp();

        FakeDestinationImageGateway::reset();
        FakeWikidataGateway::reset();

        $imageService = self::getContainer()->get(DestinationImageService::class);
        \assert($imageService instanceof DestinationImageService);
        $this->imageService = $imageService;
    }

    public function testFlagshipPlaceImageWinsOverCityFileTitle(): void
    {
        $destination = $this->createDestination();
        $flagship = new Place($destination, 'kieler-schloss', 'Kieler Schloss', 'castle', 'Ehemalige Residenz.', 54.3233, 10.1364);
        $flagship->setWikidataId('Q900001');
        $flagship->markManualOverride();
        $this->entityManager()->persist($flagship);
        $this->entityManager()->flush();

        FakeWikidataGateway::$facts['Q900001'] = new WikidataFacts('Q900001', 'Kieler Schloss', 'Ehemalige Residenz.', null, 'Kieler_Schloss.jpg');
        FakeDestinationImageGateway::$imagesByFileTitle['Kieler_Schloss.jpg'] = new LicensedImage('https://commons.test/kieler-schloss.jpg', 'Bild: Flagship Autor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)', 'CC BY-SA 4.0');
        FakeDestinationImageGateway::$imagesByFileTitle['Kiel_hafen.jpg'] = new LicensedImage('https://p18.example/kiel.jpg', 'Bild: P18 Autor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)', 'CC BY-SA 4.0');

        $this->imageService->decorate([$destination]);

        self::assertSame('https://commons.test/kieler-schloss.jpg', $destination->getImageUrl(), 'Flagship-Place-P18 gewinnt vor dem Stadtbild.');
        $this->assertGalleryContains($destination, 'https://commons.test/kieler-schloss.jpg');
    }

    public function testFlagshipWithoutP18FallsBackToCityFileTitle(): void
    {
        $destination = $this->createDestination();
        $flagship = new Place($destination, 'kieler-rathaus', 'Kieler Rathaus', 'sight', 'Rathaus der Stadt.', 54.3233, 10.1358);
        $flagship->setWikidataId('Q900002');
        $flagship->markManualOverride();
        $this->entityManager()->persist($flagship);
        $this->entityManager()->flush();

        FakeWikidataGateway::$facts['Q900002'] = new WikidataFacts('Q900002', 'Kieler Rathaus', 'Rathaus der Stadt.', null, null);
        FakeDestinationImageGateway::$imagesByFileTitle['Kiel_hafen.jpg'] = new LicensedImage('https://p18.example/kiel.jpg', 'Bild: P18 Autor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)', 'CC BY-SA 4.0');

        $this->imageService->decorate([$destination]);

        self::assertSame('https://p18.example/kiel.jpg', $destination->getImageUrl(), 'Ohne Flagship-P18 laeuft die Kette mit dem Stadtbild weiter.');
    }

    public function testStolpersteinPlacesAreIgnoredAsFlagship(): void
    {
        $destination = $this->createDestination();

        $stolperstein = new Place($destination, 'stolperstein-a-b', 'Stolperstein A B', 'monument', 'Stolperstein in Kiel.', 54.3213, 10.1349);
        $stolperstein->setWikidataId('Q900003');
        $stolperstein->markManualOverride();
        $this->entityManager()->persist($stolperstein);

        $castle = new Place($destination, 'kieler-schloss', 'Kieler Schloss', 'castle', 'Ehemalige Residenz.', 54.3233, 10.1364);
        $castle->setWikidataId('Q900004');
        $castle->markManualOverride();
        $this->entityManager()->persist($castle);
        $this->entityManager()->flush();

        FakeWikidataGateway::$facts['Q900004'] = new WikidataFacts('Q900004', 'Kieler Schloss', 'Ehemalige Residenz.', null, 'Kieler_Schloss.jpg');
        FakeDestinationImageGateway::$imagesByFileTitle['Kieler_Schloss.jpg'] = new LicensedImage('https://commons.test/kieler-schloss.jpg', 'Bild: Flagship Autor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)', 'CC BY-SA 4.0');

        $this->imageService->decorate([$destination]);

        self::assertSame('https://commons.test/kieler-schloss.jpg', $destination->getImageUrl(), 'Stolpersteine bleiben als Flagship ausgeschlossen.');
    }

    public function testManualOverrideImageIsNeverOverwritten(): void
    {
        $destination = $this->createDestination();
        $destination->markManualOverride();
        $destination->setImage('https://manual.example/kiel.jpg', 'Foto: Redaktion', 'CC BY-SA 4.0');
        $destination->setImageFetchedAt((new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->modify('-60 days'));
        $this->entityManager()->flush();

        FakeDestinationImageGateway::$image = new LicensedImage('https://text.example/kiel.jpg', 'Bild: Text Autor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)', 'CC BY-SA 4.0');

        $this->imageService->decorate([$destination]);

        self::assertSame('https://manual.example/kiel.jpg', $destination->getImageUrl(), 'Manuell gepflegte Titelbilder ueberschreibt der Backfill nie.');
        self::assertSame(0, $destination->getImageLookupAttempts(), 'Fuer manuelle Bilder laeuft kein Lookup.');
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

        self::assertNull($destination->getImageUrl(), 'Phase 5: Fehltreffer der Textsuche werden verworfen.');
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
}
