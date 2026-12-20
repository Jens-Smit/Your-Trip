<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Destination;
use App\Message\EnrichDestinationMessage;
use App\Repository\DestinationRepository;
use App\Repository\GeoImportRunRepository;
use App\Tests\Support\FakeDestinationImageGateway;
use App\Tests\Support\FakeTourismDataGateway;
use App\Tests\Support\TestDestinationFactory;
use App\Tourism\Dto\PoiRecord;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Enrichment always triggers a freely licensed title image lookup when the
 * destination has none yet (requirement: every destination needs a hero image).
 */
final class EnrichDestinationImageTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        FakeDestinationImageGateway::reset();
        FakeDestinationImageGateway::$image = new \App\Media\Dto\LicensedImage(
            'https://example.com/luebeck.jpg',
            'Foto: Max Mustermann',
            'CC BY-SA 4.0',
        );
        FakeTourismDataGateway::reset();
        FakeTourismDataGateway::$pois = [
            new PoiRecord('node/1', 'Holstentor', 'sight', 53.8656, 10.6846),
        ];
    }

    public function testEnrichmentFetchesTitleImageWhenMissing(): void
    {
        $destination = TestDestinationFactory::destination('luebeck');
        $destination->setName('Luebeck');
        $destination->setCoordinates(53.8656, 10.6846);
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        $bus = self::getContainer()->get(MessageBusInterface::class);
        \assert($bus instanceof MessageBusInterface);
        $bus->dispatch(new EnrichDestinationMessage((int) $destination->getId()));

        $this->entityManager()->clear();
        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);
        $reloaded = $repository->find((int) $destination->getId());
        \assert($reloaded instanceof Destination);
        self::assertSame('https://example.com/luebeck.jpg', $reloaded->getImageUrl());
        self::assertSame('CC BY-SA 4.0', $reloaded->getImageLicense());
    }

    public function testEnrichmentKeepsExistingTitleImage(): void
    {
        $destination = TestDestinationFactory::destination('hamburg');
        $destination->setName('Hamburg');
        $destination->setCoordinates(53.55, 9.99);
        $destination->setImage('https://example.com/alt.jpg', 'Foto: Alt', 'CC0');
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        $bus = self::getContainer()->get(MessageBusInterface::class);
        \assert($bus instanceof MessageBusInterface);
        $bus->dispatch(new EnrichDestinationMessage((int) $destination->getId()));

        $this->entityManager()->clear();
        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);
        $reloaded = $repository->find((int) $destination->getId());
        \assert($reloaded instanceof Destination);
        self::assertSame('https://example.com/alt.jpg', $reloaded->getImageUrl());
    }

    public function testEnrichmentSucceedsWhenImageLookupFails(): void
    {
        FakeDestinationImageGateway::$fail = true;

        $destination = TestDestinationFactory::destination('kopenhagen');
        $destination->setName('Kopenhagen');
        $destination->setCoordinates(55.6761, 12.5683);
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        $bus = self::getContainer()->get(MessageBusInterface::class);
        \assert($bus instanceof MessageBusInterface);
        $bus->dispatch(new EnrichDestinationMessage((int) $destination->getId()));

        $runRepository = self::getContainer()->get(GeoImportRunRepository::class);
        \assert($runRepository instanceof GeoImportRunRepository);
        $runs = $runRepository->findRecent(1);
        self::assertNotSame([], $runs);
        self::assertSame('completed', $runs[0]->getStatus(), 'Fehlgeschlagene Bildsuche scheitert die Anreicherung nicht.');
    }
}
