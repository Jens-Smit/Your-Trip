<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Place;
use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use App\Entity\TripLodging;
use App\Repository\TripLodgingRepository;
use App\Service\Trip\PlannedPlaceValidator;

/**
 * RI-1: data model for the recommendation takeover: trip_activity.kind and
 * the TripLodging entity including its validation rules.
 */
final class TripLodgingTest extends FunctionalTestCase
{
    public function testActivityKindDefaultsToActivityAndMealCanBePersisted(): void
    {
        $this->seedDestination();

        $owner = $this->createUser('ri1@example.com');
        $entityManager = $this->entityManager();

        $trip = new Trip('Reise nach Lissabon', 2, 0);
        $trip->setUser($owner);
        $day = new TripDay($trip, 1);
        $trip->addDay($day);

        $meal = new TripActivity($day, 'Dinner im Cervejaria', 1140, 90);
        $meal->setKind(TripActivity::KIND_MEAL);
        $day->addActivity($meal);

        $entityManager->persist($trip);
        $entityManager->flush();

        $entityManager->clear();
        $reloadedTrip = $entityManager->find(Trip::class, $trip->getId());
        self::assertNotNull($reloadedTrip);
        $activities = $reloadedTrip->getDays()->first()->getActivities();
        $firstActivity = $activities->first();
        self::assertInstanceOf(TripActivity::class, $firstActivity);
        self::assertSame(TripActivity::KIND_MEAL, $firstActivity->getKind());
    }

    public function testLodgingPersistsWithStayPeriodAndOptionalCost(): void
    {
        $entityManager = $this->entityManager();
        $destination = \App\Tests\Support\TestDestinationFactory::destination();
        $entityManager->persist($destination);
        $lodgingPlace = new Place($destination, 'hotel-aurora', 'Hotel Aurora', 'hotel', 'Kleines Hotel.', 38.72, -9.14);
        $entityManager->persist($lodgingPlace);
        $entityManager->flush();

        $owner = $this->createUser('ri1b@example.com');
        $trip = new Trip('Reise nach Lissabon', 2, 0);
        $trip->setUser($owner);
        $trip->setDestination($destination);

        $lodging = new TripLodging($trip, $lodgingPlace, 1, 4);
        $lodging->setEstimatedCostMinor(24000);
        $trip->addLodging($lodging);

        $entityManager->persist($trip);
        $entityManager->flush();
        $entityManager->clear();

        $repository = self::getContainer()->get(TripLodgingRepository::class);
        \assert($repository instanceof TripLodgingRepository);
        $reloadedTrip = $entityManager->find(Trip::class, $trip->getId());
        \assert($reloadedTrip instanceof Trip);
        $reloaded = $repository->findOneByTrip($reloadedTrip);
        self::assertNotNull($reloaded);
        self::assertSame('Hotel Aurora', $reloaded->getPlace()->getName());
        self::assertSame(1, $reloaded->getCheckInDayIndex());
        self::assertSame(4, $reloaded->getCheckOutDayIndex());
        self::assertSame(24000, $reloaded->getEstimatedCostMinor());
    }

    public function testValidatorRejectsWrongCategoryForeignDestinationAndUnpublishedPlaces(): void
    {
        $entityManager = $this->entityManager();
        $validator = new PlannedPlaceValidator();

        $destination = \App\Tests\Support\TestDestinationFactory::destination();
        $entityManager->persist($destination);
        $sight = \App\Tests\Support\TestDestinationFactory::places($destination)[0];
        $entityManager->persist($sight);
        $restaurant = new Place($destination, 'taberna-x', 'Taberna X', 'restaurant', 'Gasthaus.', 38.71, -9.13);
        $entityManager->persist($restaurant);
        $hotel = new Place($destination, 'hotel-b', 'Hotel B', 'hotel', 'Hotel.', 38.72, -9.14);
        $entityManager->persist($hotel);
        $unpublishedHotel = new Place($destination, 'hotel-c', 'Hotel C', 'hotel', 'Hotel.', 38.72, -9.15);
        $unpublishedHotel->setPublished(false);
        $entityManager->persist($unpublishedHotel);
        $entityManager->flush();

        $otherDestination = \App\Tests\Support\TestDestinationFactory::destination('porto');
        $entityManager->persist($otherDestination);
        $foreignHotel = new Place($otherDestination, 'hotel-p', 'Hotel P', 'hotel', 'Hotel.', 41.15, -8.61);
        $entityManager->persist($foreignHotel);
        $entityManager->flush();

        $owner = $this->createUser('ri1c@example.com');
        $trip = new Trip('Reise nach Lissabon', 2, 0);
        $trip->setUser($owner);
        $trip->setDestination($destination);

        $validator->assertValidLodgingPlace($trip, $hotel);
        $validator->assertValidMealPlace($trip, $restaurant);

        try {
            $validator->assertValidMealPlace($trip, $sight);
            self::fail('Sight darf nicht als Mahlzeit uebernommen werden.');
        } catch (\InvalidArgumentException $exception) {
            self::assertStringContainsString('Gastronomie', $exception->getMessage());
        }

        try {
            $validator->assertValidLodgingPlace($trip, $sight);
            self::fail('Sight darf nicht als Unterkunft uebernommen werden.');
        } catch (\InvalidArgumentException $exception) {
            self::assertStringContainsString('Unterkunft', $exception->getMessage());
        }

        try {
            $validator->assertValidLodgingPlace($trip, $unpublishedHotel);
            self::fail('Unveroeffentlichter Ort darf nicht uebernommen werden.');
        } catch (\InvalidArgumentException $exception) {
            self::assertStringContainsString('nicht verfuegbar', $exception->getMessage());
        }

        try {
            $validator->assertValidLodgingPlace($trip, $foreignHotel);
            self::fail('Ort eines anderen Reiseziels darf nicht uebernommen werden.');
        } catch (\InvalidArgumentException $exception) {
            self::assertStringContainsString('nicht zum Reiseziel', $exception->getMessage());
        }
    }
}
