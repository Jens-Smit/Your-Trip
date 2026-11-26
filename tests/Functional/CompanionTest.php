<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Trip;
use App\Entity\TripDay;
use Doctrine\ORM\EntityManagerInterface;

final class CompanionTest extends FunctionalTestCase
{
    public function testOwnerCanAskTheCompanion(): void
    {
        $this->seedDestination();

        $owner = $this->createUser('companion@example.com');
        $trip = new Trip('Reise nach Lissabon', 2, 0);
        $trip->setUser($owner);

        $entityManager = $this->entityManager();
        \assert($entityManager instanceof EntityManagerInterface);
        $entityManager->persist($trip);
        $entityManager->persist(new TripDay($trip, 1));
        $entityManager->flush();

        $this->loginUser($owner);

        $this->client->request('POST', '/trips/'.(string) $trip->getId().'/companion', [
            'question' => 'Was koennen wir bei Regen machen?',
        ]);

        self::assertResponseRedirects();
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.flash', 'Antwort des Reiseassistenten');
    }

    public function testEmptyQuestionIsRejected(): void
    {
        $this->seedDestination();

        $owner = $this->createUser('companion2@example.com');
        $trip = new Trip('Reise', 2, 0);
        $trip->setUser($owner);

        $entityManager = $this->entityManager();
        $entityManager->persist($trip);
        $entityManager->persist(new TripDay($trip, 1));
        $entityManager->flush();

        $this->loginUser($owner);

        $this->client->request('POST', '/trips/'.(string) $trip->getId().'/companion', [
            'question' => '',
        ]);

        self::assertResponseRedirects();
    }
}
