<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Trip;
use App\Repository\TripRepository;
use App\Repository\TripPlanningSessionRepository;

final class SaveTripTest extends FunctionalTestCase
{
    public function testLoggedInUserCanSaveDraftToAccount(): void
    {
        $this->seedDestination();
        $user = $this->createUser('reisende@example.com');
        $this->loginUser($user);

        $token = $this->planTrip();

        $this->client->request('POST', '/plan/'.$token.'/save');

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

        self::assertResponseRedirects('/trips/'.$trip->getId());
    }

    public function testSavedTripIsVisibleToOwner(): void
    {
        $this->seedDestination();
        $user = $this->createUser('owner@example.com');
        $this->loginUser($user);

        $token = $this->planTrip();
        $this->client->request('POST', '/plan/'.$token.'/save');
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Reise nach Lissabon');
    }

    private function planTrip(): string
    {
        $crawler = $this->client->request('GET', '/plan/new');
        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationSlug]'] = 'lissabon';

        $this->client->submit($form);

        $location = (string) $this->client->getResponse()->headers->get('Location');

        return (string) preg_replace('#^/plan/([a-f0-9]{64})$#', '$1', $location);
    }
}
