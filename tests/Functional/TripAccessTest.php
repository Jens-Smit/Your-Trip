<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Trip;
use App\Entity\TripDay;
use Doctrine\ORM\EntityManagerInterface;

final class TripAccessTest extends FunctionalTestCase
{
    public function testForeignTripIsDenied(): void
    {
        $this->seedDestination();

        $owner = $this->createUser('owner@example.com');
        $trip = new Trip('Geheime Reise', 2, 0);
        $trip->setUser($owner);

        $entityManager = $this->entityManager();
        \assert($entityManager instanceof EntityManagerInterface);
        $entityManager->persist($trip);
        $entityManager->persist(new TripDay($trip, 1));
        $entityManager->flush();

        $intruder = $this->createUser('intruder@example.com');
        $this->loginUser($intruder);

        $this->client->request('GET', '/trips/'.(string) $trip->getId());

        self::assertResponseStatusCodeSame(403);
    }

    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/trips');

        self::assertResponseRedirects('/login');
    }

    public function testTripIndexListsOwnedTrips(): void
    {
        $this->seedDestination();

        $owner = $this->createUser('owner@example.com');
        $trip = new Trip('Meine Reise', 2, 0);
        $trip->setUser($owner);

        $entityManager = $this->entityManager();
        $entityManager->persist($trip);
        $entityManager->flush();

        $this->loginUser($owner);
        $this->client->request('GET', '/trips');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('td', 'Meine Reise');
    }
}
