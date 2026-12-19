<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Accommodation;
use App\Entity\Place;
use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use App\Repository\TripActivityRepository;
use App\Repository\TripLodgingRepository;
use App\Tests\Support\TestDestinationFactory;

/**
 * RI-2: takeover of accommodation and gastronomy recommendations into the
 * trip plan (meal kind, lodging routes, misuse protection).
 */
final class RecommendationTakeoverTest extends FunctionalTestCase
{
    private Trip $trip;
    private string $tripId;

    protected function setUp(): void
    {
        parent::setUp();

        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $entityManager->persist($destination);

        foreach (TestDestinationFactory::places($destination) as $place) {
            $entityManager->persist($place);
        }

        $restaurant = new Place($destination, 'taberna-ribeira', 'Taberna Ribeira', 'restaurant', 'Gasthaus.', 38.71, -9.13);
        $entityManager->persist($restaurant);

        $hotel = new Accommodation($destination, 'Hotel Aurora', 'hotel', 38.72, -9.14, 'osm/way/1');
        $entityManager->persist($hotel);
        $entityManager->flush();

        $owner = $this->createUser('ri2@example.com');
        $trip = new Trip('Reise nach Lissabon', 2, 0);
        $trip->setUser($owner);
        $trip->setDestination($destination);
        foreach ([1, 2] as $dayIndex) {
            $trip->addDay(new TripDay($trip, $dayIndex));
        }
        $entityManager->persist($trip);
        $entityManager->flush();

        $this->loginUser($owner);
        $this->trip = $trip;
        $this->tripId = (string) $trip->getId();
    }

    public function testMealTakeoverAddsMealWithPlaceTitleAndBadge(): void
    {
        $token = $this->csrfTokenFromForm('GET', '/trips/'.$this->tripId, 'form[action$="/activities"] input[name="_token"]');

        $this->client->request('POST', '/trips/'.$this->tripId.'/activities', [
            '_token' => $token,
            'kind' => 'meal',
            'placeSlug' => 'taberna-ribeira',
            'dayIndex' => '1',
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Taberna Ribeira', $content);
        self::assertStringContainsString('Mahlzeit', $content);

        $activityRepository = self::getContainer()->get(TripActivityRepository::class);
        \assert($activityRepository instanceof TripActivityRepository);
        $meal = $activityRepository->findOneBy(['title' => 'Taberna Ribeira']);
        self::assertNotNull($meal);
        self::assertSame('meal', $meal->getKind());
        self::assertNotNull($meal->getPlace());
    }

    public function testMealStartCollisionIsResolvedWithBuffer(): void
    {
        $entityManager = $this->entityManager();
        $day = $this->trip->getDays()->first();
        \assert($day instanceof TripDay);
        $blocking = new TripActivity($day, 'Citytour', 780, 60);
        $day->addActivity($blocking);
        $entityManager->persist($blocking);
        $entityManager->flush();

        $token = $this->csrfTokenFromForm('GET', '/trips/'.$this->tripId, 'form[action$="/activities"] input[name="_token"]');

        $this->client->request('POST', '/trips/'.$this->tripId.'/activities', [
            '_token' => $token,
            'kind' => 'meal',
            'placeSlug' => 'taberna-ribeira',
            'dayIndex' => '1',
        ]);
        self::assertResponseRedirects();

        $activityRepository = self::getContainer()->get(TripActivityRepository::class);
        \assert($activityRepository instanceof TripActivityRepository);
        $meal = $activityRepository->findOneBy(['title' => 'Taberna Ribeira']);
        self::assertNotNull($meal);
        self::assertSame(810, $meal->getStartMinutes(), 'Kollision bei 780 muss um 30 Minuten verschoben werden.');
    }

    public function testMealTakeoverRejectsNonGastronomyPlace(): void
    {
        $token = $this->csrfTokenFromForm('GET', '/trips/'.$this->tripId, 'form[action$="/activities"] input[name="_token"]');

        $this->client->request('POST', '/trips/'.$this->tripId.'/activities', [
            '_token' => $token,
            'kind' => 'meal',
            'placeSlug' => 'torre-de-belem',
            'dayIndex' => '1',
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertStringContainsString('Gastronomie', (string) $this->client->getResponse()->getContent());

        $activityRepository = self::getContainer()->get(TripActivityRepository::class);
        \assert($activityRepository instanceof TripActivityRepository);
        self::assertNull($activityRepository->findOneBy(['kind' => 'meal']));
    }

    public function testLodgingAddShowsInPlanAndSecondLodgingIsRejected(): void
    {
        $token = $this->csrfTokenFromForm('GET', '/trips/'.$this->tripId, 'form[action$="/lodging"] input[name="_token"]');

        $this->client->request('POST', '/trips/'.$this->tripId.'/lodging', [
            '_token' => $token,
            'accommodationId' => (string) $this->firstAccommodationId(),
            'checkInDayIndex' => '1',
            'checkOutDayIndex' => '3',
            'costEur' => '240,50',
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Unterkunft im Plan', $content);
        self::assertStringContainsString('Hotel Aurora', $content);

        $lodgingRepository = self::getContainer()->get(TripLodgingRepository::class);
        \assert($lodgingRepository instanceof TripLodgingRepository);
        $lodging = $lodgingRepository->findOneByTrip($this->trip);
        self::assertNotNull($lodging);
        self::assertSame(24050, $lodging->getEstimatedCostMinor());
        self::assertSame(3, $lodging->getCheckOutDayIndex());

        $this->client->request('POST', '/trips/'.$this->tripId.'/lodging', [
            '_token' => $token,
            'accommodationId' => (string) $this->firstAccommodationId(),
            'checkInDayIndex' => '1',
            'checkOutDayIndex' => '2',
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertStringContainsString('bereits eine Unterkunft', (string) $this->client->getResponse()->getContent());
    }

    public function testLodgingDeleteRemovesLodging(): void
    {
        $lodgingRepository = self::getContainer()->get(TripLodgingRepository::class);
        \assert($lodgingRepository instanceof TripLodgingRepository);

        $addToken = $this->csrfTokenFromForm('GET', '/trips/'.$this->tripId, 'form[action$="/lodging"] input[name="_token"]');
        $this->client->request('POST', '/trips/'.$this->tripId.'/lodging', [
            '_token' => $addToken,
            'accommodationId' => (string) $this->firstAccommodationId(),
            'checkInDayIndex' => '1',
            'checkOutDayIndex' => '2',
        ]);
        self::assertResponseRedirects();

        $deleteToken = $this->csrfTokenFromForm('GET', '/trips/'.$this->tripId, 'form[action$="/lodging/delete"] input[name="_token"]');
        $this->client->request('POST', '/trips/'.$this->tripId.'/lodging/delete', ['_token' => $deleteToken]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertStringContainsString('aus dem Plan entfernt', (string) $this->client->getResponse()->getContent());
        self::assertNull($lodgingRepository->findOneByTrip($this->trip));
    }

    public function testForeignTripIsDenied(): void
    {
        $intruder = $this->createUser('intruder@example.com');
        $this->loginUser($intruder);

        $this->client->request('POST', '/trips/'.$this->tripId.'/lodging', [
            '_token' => 'invalid',
            'accommodationId' => '1',
            'checkInDayIndex' => '1',
            'checkOutDayIndex' => '2',
        ]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testLodgingRejectsStayPeriodOutsideTripDays(): void
    {
        $token = $this->csrfTokenFromForm('GET', '/trips/'.$this->tripId, 'form[action$="/lodging"] input[name="_token"]');

        $this->client->request('POST', '/trips/'.$this->tripId.'/lodging', [
            '_token' => $token,
            'accommodationId' => (string) $this->firstAccommodationId(),
            'checkInDayIndex' => '5',
            'checkOutDayIndex' => '7',
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertStringContainsString('Aufenthaltszeitraum', (string) $this->client->getResponse()->getContent());
    }

    private function firstAccommodationId(): int
    {
        $entityManager = $this->entityManager();
        $accommodation = $entityManager->createQuery('SELECT a FROM App\\Entity\\Accommodation a ORDER BY a.id ASC')
            ->setMaxResults(1)
            ->getSingleResult();
        \assert($accommodation instanceof Accommodation);

        return (int) $accommodation->getId();
    }
}
