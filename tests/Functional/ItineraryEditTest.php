<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use Doctrine\ORM\EntityManagerInterface;

final class ItineraryEditTest extends FunctionalTestCase
{
    public function testOwnerCanAddAndRemoveActivities(): void
    {
        $this->seedDestination();

        $owner = $this->createUser('editor@example.com');
        $trip = new Trip('Reise nach Lissabon', 2, 0);
        $trip->setUser($owner);

        $entityManager = $this->entityManager();

        $day = new TripDay($trip, 1);
        $trip->addDay($day);
        $existingActivity = new TripActivity($day, 'Torre de Belem', 540, 60);
        $day->addActivity($existingActivity);

        $entityManager->persist($trip);
        $entityManager->flush();

        $this->loginUser($owner);
        $tripId = (string) $trip->getId();

        $addToken = $this->csrfTokenFromForm('GET', '/trips/'.$tripId.'/itinerary', 'form[action$="/activities"] input[name="_token"]');

        $this->client->request('POST', '/trips/'.$tripId.'/activities', [
            '_token' => $addToken,
            'title' => 'Alfama Rundgang',
            'dayIndex' => '1',
            'startMinutes' => '900',
            'durationMinutes' => '90',
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Alfama Rundgang', (string) $this->client->getResponse()->getContent());

        $deleteToken = $this->csrfTokenFromForm(
            'GET',
            '/trips/'.$tripId.'/itinerary',
            'form[action$="/activities/'.(string) $existingActivity->getId().'/delete"] input[name="_token"]',
        );

        $this->client->request('POST', '/trips/'.$tripId.'/activities/'.(string) $existingActivity->getId().'/delete', [
            '_token' => $deleteToken,
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    public function testAddingActivityRequiresTitle(): void
    {
        $this->seedDestination();

        $owner = $this->createUser('editor2@example.com');
        $trip = new Trip('Reise', 2, 0);
        $trip->setUser($owner);

        $entityManager = $this->entityManager();
        $entityManager->persist($trip);
        $entityManager->persist(new TripDay($trip, 1));
        $entityManager->flush();

        $this->loginUser($owner);

        $addToken = $this->csrfTokenFromForm('GET', '/trips/'.(string) $trip->getId().'/itinerary', 'form[action$="/activities"] input[name="_token"]');

        $this->client->request('POST', '/trips/'.(string) $trip->getId().'/activities', [
            '_token' => $addToken,
            'title' => '',
            'dayIndex' => '1',
            'startMinutes' => '900',
            'durationMinutes' => '90',
        ]);

        self::assertResponseRedirects();
    }

    public function testAddWithoutCsrfTokenIsRejected(): void
    {
        $this->seedDestination();

        $owner = $this->createUser('csrf-add@example.com');
        $trip = new Trip('Reise', 2, 0);
        $trip->setUser($owner);

        $entityManager = $this->entityManager();
        $entityManager->persist($trip);
        $entityManager->persist(new TripDay($trip, 1));
        $entityManager->flush();

        $this->loginUser($owner);

        $this->client->request('POST', '/trips/'.(string) $trip->getId().'/activities', [
            'title' => 'Alfama Rundgang',
            'dayIndex' => '1',
            'startMinutes' => '900',
            'durationMinutes' => '90',
        ]);

        self::assertResponseStatusCodeSame(403);
    }

    public function testDeleteWithInvalidCsrfTokenIsRejected(): void
    {
        $this->seedDestination();

        $owner = $this->createUser('csrf-delete@example.com');
        $trip = new Trip('Reise', 2, 0);
        $trip->setUser($owner);

        $entityManager = $this->entityManager();
        $day = new TripDay($trip, 1);
        $trip->addDay($day);
        $activity = new TripActivity($day, 'Torre de Belem', 540, 60);
        $day->addActivity($activity);
        $entityManager->persist($trip);
        $entityManager->flush();

        $this->loginUser($owner);

        $this->client->request('POST', '/trips/'.(string) $trip->getId().'/activities/'.(string) $activity->getId().'/delete', [
            '_token' => 'invalid',
        ]);

        self::assertResponseStatusCodeSame(403);
    }

    public function testActivityEndingAfterMidnightIsRejected(): void
    {
        $this->seedDestination();

        $owner = $this->createUser('late-activity@example.com');
        $trip = new Trip('Reise', 2, 0);
        $trip->setUser($owner);

        $entityManager = $this->entityManager();
        $entityManager->persist($trip);
        $entityManager->persist(new TripDay($trip, 1));
        $entityManager->flush();

        $this->loginUser($owner);

        $addToken = $this->csrfTokenFromForm('GET', '/trips/'.(string) $trip->getId().'/itinerary', 'form[action$="/activities"] input[name="_token"]');

        $this->client->request('POST', '/trips/'.(string) $trip->getId().'/activities', [
            '_token' => $addToken,
            'title' => 'Nachtfuehrung',
            'dayIndex' => '1',
            'startMinutes' => '1380',
            'durationMinutes' => '120',
        ]);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertStringContainsString('24:00 Uhr', (string) $this->client->getResponse()->getContent());
    }

    public function testActivityWithOutOfRangeStartMinutesIsRejected(): void
    {
        $this->seedDestination();

        $owner = $this->createUser('range-activity@example.com');
        $trip = new Trip('Reise', 2, 0);
        $trip->setUser($owner);

        $entityManager = $this->entityManager();
        $entityManager->persist($trip);
        $entityManager->persist(new TripDay($trip, 1));
        $entityManager->flush();

        $this->loginUser($owner);

        $addToken = $this->csrfTokenFromForm('GET', '/trips/'.(string) $trip->getId().'/itinerary', 'form[action$="/activities"] input[name="_token"]');

        $this->client->request('POST', '/trips/'.(string) $trip->getId().'/activities', [
            '_token' => $addToken,
            'title' => 'Unzulaessige Zeit',
            'dayIndex' => '1',
            'startMinutes' => '1440',
            'durationMinutes' => '60',
        ]);

        self::assertResponseRedirects();
    }

    public function testActivityOnUnknownDayIsRejected(): void
    {
        $this->seedDestination();

        $owner = $this->createUser('day-activity@example.com');
        $trip = new Trip('Reise', 2, 0);
        $trip->setUser($owner);

        $entityManager = $this->entityManager();
        $entityManager->persist($trip);
        $entityManager->persist(new TripDay($trip, 1));
        $entityManager->flush();

        $this->loginUser($owner);

        $addToken = $this->csrfTokenFromForm('GET', '/trips/'.(string) $trip->getId().'/itinerary', 'form[action$="/activities"] input[name="_token"]');

        $this->client->request('POST', '/trips/'.(string) $trip->getId().'/activities', [
            '_token' => $addToken,
            'title' => 'Ferner Tag',
            'dayIndex' => '5',
            'startMinutes' => '600',
            'durationMinutes' => '60',
        ]);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertStringContainsString('gehoert nicht zu deiner Reise', (string) $this->client->getResponse()->getContent());
    }
}
