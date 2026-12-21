<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Command\MetricsReportCommand;
use App\Entity\Accommodation;
use App\Entity\DataSource;
use App\Entity\GeoImportRun;
use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use App\Entity\TripLodging;
use App\Tests\Support\TestDestinationFactory;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * RI-4: aggregated takeover counters (meals, lodgings) in app:metrics:report.
 * Counters only - no personal data.
 */
final class MetricsReportTest extends FunctionalTestCase
{
    public function testReportContainsTakeoverCounters(): void
    {
        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $entityManager->persist($destination);
        $accommodation = new Accommodation($destination, 'Hotel Aurora', 'hotel', 38.72, -9.14);
        $entityManager->persist($accommodation);
        $entityManager->flush();

        $owner = $this->createUser('ri4@example.com');
        $trip = new Trip('Reise nach Lissabon', 2, 0);
        $trip->setUser($owner);
        $trip->setDestination($destination);

        $day = new TripDay($trip, 1);
        $meal = new TripActivity($day, 'Taberna Ribeira', 1140, 90);
        $meal->setKind(TripActivity::KIND_MEAL);
        $day->addActivity($meal);
        $trip->addDay($day);
        $trip->addLodging(new TripLodging($trip, $accommodation, 1, 2));

        $entityManager->persist($trip);
        $entityManager->flush();

        $command = self::getContainer()->get(MetricsReportCommand::class);
        \assert($command instanceof MetricsReportCommand);
        $tester = new CommandTester($command);
        $tester->execute([]);

        $output = $tester->getDisplay();
        self::assertStringContainsString('Uebernommene Mahlzeiten gesamt: 1', $output);
        self::assertStringContainsString('Uebernommene Unterkuenfte gesamt: 1', $output);
    }


    public function testReportContainsProviderRunStats(): void
    {
        $entityManager = $this->entityManager();

        $completed = new GeoImportRun(GeoImportRun::SCOPE_COUNTRY, DataSource::GEONAMES, 'DE');
        $completed->markCompleted();
        $entityManager->persist($completed);

        $failed = new GeoImportRun(GeoImportRun::SCOPE_ENRICH, DataSource::OPENSTREETMAP, 'lissabon');
        $failed->markFailed('Overpass-Fehler (Code 22)');
        $entityManager->persist($failed);

        $entityManager->flush();

        $command = self::getContainer()->get(MetricsReportCommand::class);
        \assert($command instanceof MetricsReportCommand);
        $tester = new CommandTester($command);
        $tester->execute([]);

        $output = $tester->getDisplay();
        self::assertStringContainsString('Provider-Laeufe (7 Tage) geonames: 1 erfolgreich, 0 fehlgeschlagen (Fehlerquote 0.0%)', $output);
        self::assertStringContainsString('Provider-Laeufe (7 Tage) openstreetmap: 0 erfolgreich, 1 fehlgeschlagen (Fehlerquote 100.0%)', $output);
    }
}
