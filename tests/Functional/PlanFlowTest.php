<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\TripPlanningSessionRepository;

final class PlanFlowTest extends FunctionalTestCase
{
    public function testAnonymousUserCanPlanATrip(): void
    {
        $this->seedDestination();

        $crawler = $this->client->request('GET', '/plan/new');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationSlug]'] = 'lissabon';
        $form['trip_planning_request[startDate]'] = '2026-06-01';
        $form['trip_planning_request[endDate]'] = '2026-06-03';
        $form['trip_planning_request[adults]'] = '2';
        $form['trip_planning_request[children]'] = '1';
        $form['trip_planning_request[budgetTotalMinor]'] = '100000';
        $form['trip_planning_request[mobility]'] = 'public_transport';

        $this->client->submit($form);

        self::assertResponseRedirects();
        $location = (string) $this->client->getResponse()->headers->get('Location');
        $token = (string) preg_replace('#^/plan/([a-f0-9]{64})$#', '$1', $location);

        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Dein Reiseentwurf');
        self::assertSelectorTextContains('.day h3', 'Tag 1');

        $container = self::getContainer();
        $sessionRepository = $container->get(TripPlanningSessionRepository::class);
        \assert($sessionRepository instanceof TripPlanningSessionRepository);
        $session = $sessionRepository->findOneByToken($token);

        self::assertNotNull($session);
        self::assertSame('completed', $session->getStatus());
        self::assertNotNull($session->getTrip());
        self::assertSame(2, $session->getTrip()->getAdults());
        self::assertNull($session->getTrip()->getUser(), 'Der Entwurf gehoert noch keinem Nutzer.');
    }

    public function testStatusEndpointReportsCompleted(): void
    {
        $this->seedDestination();

        $crawler = $this->client->request('GET', '/plan/new');
        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationSlug]'] = 'lissabon';

        $this->client->submit($form);
        $location = (string) $this->client->getResponse()->headers->get('Location');
        $token = (string) preg_replace('#^/plan/([a-f0-9]{64})$#', '$1', $location);

        $this->client->request('GET', '/plan/'.$token.'/status');

        self::assertResponseIsSuccessful();
        $json = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($json);
        self::assertSame('completed', $json['status'] ?? null);
    }

    public function testUnknownSessionTokenIsNotFound(): void
    {
        $token = str_repeat('a', 64);

        $this->client->request('GET', '/plan/'.$token);

        self::assertResponseStatusCodeSame(404);
    }
}
