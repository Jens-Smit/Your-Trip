<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Accommodation;
use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use App\Entity\TripLodging;
use App\Service\Trip\TripExportService;
use App\Tests\Support\TestDestinationFactory;

/**
 * RI-3: manual cost inputs for meals and lodging flow into the day sums and
 * the planned total; the premium gate for the day-sum display stays
 * unchanged.
 */
final class TripBudgetLodgingTest extends FunctionalTestCase
{
    public function testLodgingCostFlowsIntoDaySumsAndPlannedTotal(): void
    {
        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $entityManager->persist($destination);
        $accommodation = new Accommodation($destination, 'Hotel Aurora', 'hotel', 38.72, -9.14);
        $entityManager->persist($accommodation);
        $entityManager->flush();

        $owner = $this->createUser('ri3@example.com');
        $trip = new Trip('Reise nach Lissabon', 2, 0);
        $trip->setUser($owner);
        $trip->setDestination($destination);

        $day1 = new TripDay($trip, 1);
        $meal = new TripActivity($day1, 'Taberna', 1140, 90);
        $meal->setKind(TripActivity::KIND_MEAL);
        $meal->setEstimatedCostMinor(2500);
        $day1->addActivity($meal);
        $trip->addDay($day1);

        $day2 = new TripDay($trip, 2);
        $trip->addDay($day2);

        $lodging = new TripLodging($trip, $accommodation, 1, 3);
        $lodging->setEstimatedCostMinor(10001);
        $trip->addLodging($lodging);

        $entityManager->persist($trip);
        $entityManager->flush();

        $exportService = self::getContainer()->get(TripExportService::class);
        \assert($exportService instanceof TripExportService);
        $daySums = $exportService->dayCostsMinor($trip);

        self::assertSame(2500 + 5001, $daySums[1], 'Erste Nacht erhaelt den groesseren Restanteil der Unterkunftskosten.');
        self::assertSame(5000, $daySums[2]);
        self::assertSame(12501, $trip->getPlannedCostMinor(), 'Gesamtsumme enthaelt Mahlzeit- und Unterkunftskosten.');
    }
}
