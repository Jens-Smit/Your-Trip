<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Media\Dto\LicensedImage;
use App\Repository\DestinationRepository;
use App\Tests\Support\FakeDestinationImageGateway;
use App\Tests\Support\TestDestinationFactory;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Bild-Backfill (app:images:backfill): laeuft taeglich im Scheduler und
 * fuellt fehlende Titelbilder ueber die deterministische Kette nach.
 */
final class ImageBackfillCommandTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        FakeDestinationImageGateway::reset();
    }

    public function testBackfillFillsMissingImage(): void
    {
        $destination = TestDestinationFactory::destination('kiel');
        $destination->setName('Kiel');
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        FakeDestinationImageGateway::$image = new LicensedImage('https://text.example/kiel.jpg', 'Bild: Text Autor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)', 'CC BY-SA 4.0');

        $command = self::getContainer()->get(\App\Command\ImageBackfillCommand::class);
        \assert($command instanceof \App\Command\ImageBackfillCommand);

        $tester = new CommandTester($command);
        $tester->execute(['--limit' => '10']);

        self::assertSame(0, $tester->getStatusCode());

        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);
        $reloaded = $repository->findOneBySlugIncludingUnpublished('kiel');
        \assert($reloaded !== null);

        self::assertSame('https://text.example/kiel.jpg', $reloaded->getImageUrl());
    }

    public function testBackfillLeavesFreshNegativeCacheAlone(): void
    {
        $destination = TestDestinationFactory::destination('kiel');
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        $command = self::getContainer()->get(\App\Command\ImageBackfillCommand::class);
        \assert($command instanceof \App\Command\ImageBackfillCommand);

        $first = new CommandTester($command);
        $first->execute(['--limit' => '10']);

        $second = new CommandTester($command);
        $second->execute(['--limit' => '10']);

        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);
        $reloaded = $repository->findOneBySlugIncludingUnpublished('kiel');
        \assert($reloaded !== null);

        // Der zweite Lauf innerhalb des 1-Tage-Fensters fuehrt keinen
        // Lookup aus; der Zaehler bleibt bei einem Versuch.
        self::assertSame(1, $reloaded->getImageLookupAttempts());
    }
}
