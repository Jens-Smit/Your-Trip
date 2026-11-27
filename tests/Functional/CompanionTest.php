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
        $entityManager->persist($trip);
        $entityManager->persist(new TripDay($trip, 1));
        $entityManager->flush();

        $this->loginUser($owner);

        $questionToken = $this->csrfTokenFromForm('GET', '/trips/'.(string) $trip->getId(), 'form[action$="/companion"] input[name="_token"]');

        $this->client->request('POST', '/trips/'.(string) $trip->getId().'/companion', [
            '_token' => $questionToken,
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

        $questionToken = $this->csrfTokenFromForm('GET', '/trips/'.(string) $trip->getId(), 'form[action$="/companion"] input[name="_token"]');

        $this->client->request('POST', '/trips/'.(string) $trip->getId().'/companion', [
            '_token' => $questionToken,
            'question' => '',
        ]);

        self::assertResponseRedirects();
    }

    public function testQuestionWithoutCsrfTokenIsRejected(): void
    {
        $this->seedDestination();

        $owner = $this->createUser('csrf-companion@example.com');
        $trip = new Trip('Reise', 2, 0);
        $trip->setUser($owner);

        $entityManager = $this->entityManager();
        $entityManager->persist($trip);
        $entityManager->persist(new TripDay($trip, 1));
        $entityManager->flush();

        $this->loginUser($owner);

        $this->client->request('POST', '/trips/'.(string) $trip->getId().'/companion', [
            'question' => 'Was koennen wir bei Regen machen?',
        ]);

        self::assertResponseStatusCodeSame(403);
    }

    public function testOverlongQuestionIsRejected(): void
    {
        $this->seedDestination();

        $owner = $this->createUser('long-companion@example.com');
        $trip = new Trip('Reise', 2, 0);
        $trip->setUser($owner);

        $entityManager = $this->entityManager();
        $entityManager->persist($trip);
        $entityManager->persist(new TripDay($trip, 1));
        $entityManager->flush();

        $this->loginUser($owner);

        $questionToken = $this->csrfTokenFromForm('GET', '/trips/'.(string) $trip->getId(), 'form[action$="/companion"] input[name="_token"]');

        $this->client->request('POST', '/trips/'.(string) $trip->getId().'/companion', [
            '_token' => $questionToken,
            'question' => str_repeat('a', 501),
        ]);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertStringContainsString('zu lang', (string) $this->client->getResponse()->getContent());
    }
}
