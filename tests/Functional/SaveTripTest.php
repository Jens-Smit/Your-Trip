<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Trip;
use App\Repository\TripRepository;
use App\Repository\TripPlanningSessionRepository;

final class SaveTripTest extends FunctionalTestCase
{
    public function testResultPageSavesDraftToAccountAutomatically(): void
    {
        $this->seedDestination();
        $user = $this->createUser('reisende@example.com');
        $this->loginUser($user);

        $token = $this->planTrip();

        $this->client->request('GET', '/plan/'.$token);
        self::assertResponseIsSuccessful();

        $repository = self::getContainer()->get(TripRepository::class);
        \assert($repository instanceof TripRepository);
        $sessionRepository = self::getContainer()->get(TripPlanningSessionRepository::class);
        \assert($sessionRepository instanceof TripPlanningSessionRepository);
        $session = $sessionRepository->findOneByToken($token);
        \assert($session !== null);

        $trip = $session->getTrip();
        self::assertNotNull($trip);
        self::assertNotNull($trip->getUser());
        self::assertSame($user->getId(), $trip->getUser()->getId());

        $savedTrip = $repository->find($trip->getId());
        self::assertInstanceOf(Trip::class, $savedTrip);
        self::assertNotNull($savedTrip->getUser());

        self::assertStringContainsString('Tagesplanung bearbeiten', (string) $this->client->getResponse()->getContent());
    }

    public function testSavedTripIsVisibleToOwner(): void
    {
        $this->seedDestination();
        $user = $this->createUser('owner@example.com');
        $this->loginUser($user);

        $token = $this->planTrip();

        $this->client->request('GET', '/plan/'.$token);
        $tripId = $this->tripIdForToken($token);
        $this->client->request('GET', '/trips/'.$tripId);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Reise nach Lissabon');
    }

    private function tripIdForToken(string $token): string
    {
        $sessionRepository = self::getContainer()->get(TripPlanningSessionRepository::class);
        \assert($sessionRepository instanceof TripPlanningSessionRepository);
        $session = $sessionRepository->findOneByToken($token);
        \assert($session !== null && $session->getTrip() !== null && $session->getTrip()->getId() !== null);

        return (string) $session->getTrip()->getId();
    }

    private function planTrip(): string
    {
        $crawler = $this->client->request('GET', '/plan/new');
        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationQuery]'] = 'Lissabon';

        $this->client->submit($form);

        $location = (string) $this->client->getResponse()->headers->get('Location');

        return (string) preg_replace('#^/plan/([a-f0-9]{64})$#', '$1', $location);
    }

    public function testSaveWithoutCsrfTokenIsRejected(): void
    {
        $this->seedDestination();
        $user = $this->createUser('csrf-save@example.com');
        $this->loginUser($user);

        $token = $this->planTrip();

        $this->client->request('POST', '/plan/'.$token.'/save');

        self::assertResponseStatusCodeSame(403);
    }

    public function testSaveWithInvalidCsrfTokenIsRejected(): void
    {
        $this->seedDestination();
        $user = $this->createUser('csrf-save-2@example.com');
        $this->loginUser($user);

        $token = $this->planTrip();

        $this->client->request('POST', '/plan/'.$token.'/save', ['_token' => 'invalid']);

        self::assertResponseStatusCodeSame(403);
    }

    public function testExpiredSessionIsNotFound(): void
    {
        $this->seedDestination();
        $user = $this->createUser('expired@example.com');
        $this->loginUser($user);

        $token = $this->planTrip();

        $sessionRepository = self::getContainer()->get(TripPlanningSessionRepository::class);
        \assert($sessionRepository instanceof TripPlanningSessionRepository);
        $session = $sessionRepository->findOneByToken($token);
        \assert($session !== null);
        $session->setExpiresAt(new \DateTimeImmutable('-1 hour', new \DateTimeZone('UTC')));
        $sessionRepository->save($session);

        $this->client->request('GET', '/plan/'.$token);

        self::assertResponseStatusCodeSame(404);
    }
}
