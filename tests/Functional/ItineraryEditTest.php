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
        \assert($entityManager instanceof EntityManagerInterface);

        $day = new TripDay($trip, 1);
        $trip->addDay($day);
        $existingActivity = new TripActivity($day, 'Torre de Belem', 540, 60);
        $day->addActivity($existingActivity);

        $entityManager->persist($trip);
        $entityManager->flush();

        $this->loginUser($owner);
        $tripId = (string) $trip->getId();

        $this->client->request('POST', '/trips/'.$tripId.'/activities', [
            'title' => 'Alfama Rundgang',
            'dayIndex' => '1',
            'startMinutes' => '900',
            'durationMinutes' => '90',
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.activity', 'Alfama Rundgang');

        $this->client->request('POST', '/trips/'.$tripId.'/activities/'.(string) $existingActivity->getId().'/delete');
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

        $this->client->request('POST', '/trips/'.(string) $trip->getId().'/activities', [
            'title' => '',
            'dayIndex' => '1',
            'startMinutes' => '900',
            'durationMinutes' => '90',
        ]);

        self::assertResponseRedirects();
    }
}
