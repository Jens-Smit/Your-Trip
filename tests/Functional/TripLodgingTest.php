<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Accommodation;
use App\Entity\Place;
use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use App\Entity\TripLodging;
use App\Repository\TripLodgingRepository;
use App\Service\Trip\PlannedPlaceValidator;
use App\Tests\Support\TestDestinationFactory;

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
        $firstDay = $reloadedTrip->getDays()->first();
        self::assertInstanceOf(TripDay::class, $firstDay);
        $activities = $firstDay->getActivities();
        $firstActivity = $activities->first();
        self::assertInstanceOf(TripActivity::class, $firstActivity);
        self::assertSame(TripActivity::KIND_MEAL, $firstActivity->getKind());
    }

    public function testLodgingPersistsWithStayPeriodAndOptionalCost(): void
    {
        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $entityManager->persist($destination);
        $accommodation = new Accommodation($destination, 'Hotel Aurora', 'hotel', 38.72, -9.14, 'osm/way/123');
        $entityManager->persist($accommodation);
        $entityManager->flush();

        $owner = $this->createUser('ri1b@example.com');
        $trip = new Trip('Reise nach Lissabon', 2, 0);
        $trip->setUser($owner);
        $trip->setDestination($destination);

        $lodging = new TripLodging($trip, $accommodation, 1, 4);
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
        self::assertSame('Hotel Aurora', $reloaded->getAccommodation()->getName());
        self::assertSame(1, $reloaded->getCheckInDayIndex());
        self::assertSame(4, $reloaded->getCheckOutDayIndex());
        self::assertSame(24000, $reloaded->getEstimatedCostMinor());
    }

    public function testValidatorRejectsWrongCategoryForeignDestinationAndUnpublishedPlaces(): void
    {
        $entityManager = $this->entityManager();
        $validator = new PlannedPlaceValidator();

        $destination = TestDestinationFactory::destination();
        $entityManager->persist($destination);
        $sight = TestDestinationFactory::places($destination)[0];
        $entityManager->persist($sight);
        $restaurant = new Place($destination, 'taberna-x', 'Taberna X', 'restaurant', 'Gasthaus.', 38.71, -9.13);
        $entityManager->persist($restaurant);
        $unpublishedRestaurant = new Place($destination, 'taberna-y', 'Taberna Y', 'restaurant', 'Gasthaus.', 38.71, -9.13);
        $unpublishedRestaurant->setPublished(false);
        $entityManager->persist($unpublishedRestaurant);

        $otherDestination = TestDestinationFactory::destination('porto');
        $entityManager->persist($otherDestination);
        $foreignAccommodation = new Accommodation($otherDestination, 'Hotel P', 'hotel', 41.15, -8.61);
        $entityManager->persist($foreignAccommodation);
        $foreignRestaurant = new Place($otherDestination, 'taberna-p', 'Taberna P', 'restaurant', 'Gasthaus.', 41.15, -8.61);
        $entityManager->persist($foreignRestaurant);
        $entityManager->flush();

        $owner = $this->createUser('ri1c@example.com');
        $trip = new Trip('Reise nach Lissabon', 2, 0);
        $trip->setUser($owner);
        $trip->setDestination($destination);

        $hotel = new Accommodation($destination, 'Hotel B', 'hotel', 38.72, -9.14);
        $entityManager->persist($hotel);
        $entityManager->flush();

        $validator->assertValidLodgingAccommodation($trip, $hotel);
        $validator->assertValidMealPlace($trip, $restaurant);

        try {
            $validator->assertValidMealPlace($trip, $sight);
            self::fail('Sight darf nicht als Mahlzeit uebernommen werden.');
        } catch (\InvalidArgumentException $exception) {
            self::assertStringContainsString('Gastronomie', $exception->getMessage());
        }

        try {
            $validator->assertValidMealPlace($trip, $unpublishedRestaurant);
            self::fail('Unveroeffentlichter Ort darf nicht uebernommen werden.');
        } catch (\InvalidArgumentException $exception) {
            self::assertStringContainsString('nicht verfuegbar', $exception->getMessage());
        }

        try {
            $validator->assertValidMealPlace($trip, $foreignRestaurant);
            self::fail('Ort eines anderen Reiseziels darf nicht uebernommen werden.');
        } catch (\InvalidArgumentException $exception) {
            self::assertStringContainsString('nicht zum Reiseziel', $exception->getMessage());
        }

        try {
            $validator->assertValidLodgingAccommodation($trip, $foreignAccommodation);
            self::fail('Unterkunft eines anderen Reiseziels darf nicht uebernommen werden.');
        } catch (\InvalidArgumentException $exception) {
            self::assertStringContainsString('nicht zum Reiseziel', $exception->getMessage());
        }
    }
}
