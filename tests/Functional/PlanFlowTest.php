<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\TripPlanningSessionRepository;

final class PlanFlowTest extends FunctionalTestCase
{
    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $this->seedDestination();

        $this->client->request('GET', '/plan/new');

        self::assertResponseRedirects('/login');
    }

    public function testQuickPlanQueryPrefillsWizardWithoutCreatingSession(): void
    {
        $this->seedDestination();
        $this->loginUser($this->createUser('quick-plan@example.com'));

        $crawler = $this->client->request('GET', '/plan/new?destination=Lissabon&startDate=2026-06-01&adults=3');

        self::assertResponseIsSuccessful();
        self::assertSame('Lissabon', $crawler->filter('#trip_planning_request_destinationQuery')->attr('value'));
        self::assertSame('2026-06-01', $crawler->filter('#trip_planning_request_startDate')->attr('value'));
        self::assertSame('2026-06-01', $crawler->filter('#trip_planning_request_endDate')->attr('value'));
        self::assertSame('3', $crawler->filter('#trip_planning_request_adults')->attr('value'));

        $sessionRepository = self::getContainer()->get(TripPlanningSessionRepository::class);
        \assert($sessionRepository instanceof TripPlanningSessionRepository);
        self::assertCount(0, $sessionRepository->findAll());
    }

    public function testLoggedInUserCanPlanATrip(): void
    {
        $this->seedDestination();
        $user = $this->createUser('planer@example.com');
        $this->loginUser($user);

        $crawler = $this->client->request('GET', '/plan/new');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationQuery]'] = 'Lissabon';
        $form['trip_planning_request[startDate]'] = '2026-06-01';
        $form['trip_planning_request[endDate]'] = '2026-06-03';
        $form['trip_planning_request[adults]'] = '2';
        $form['trip_planning_request[children]'] = '1';
        $form['trip_planning_request[budgetEur]'] = '1000';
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
        self::assertNotNull($session->getTrip()->getUser(), 'Der Entwurf wird beim Anzeigen des Ergebnisses automatisch unter "Meine Reisen" gespeichert.');
        self::assertTrue($session->isOwnedBy($user), 'Die Sitzung gehoert dem planenden Nutzer.');
    }

    public function testStatusEndpointReportsCompleted(): void
    {
        $this->seedDestination();
        $user = $this->createUser('status@example.com');
        $this->loginUser($user);

        $crawler = $this->client->request('GET', '/plan/new');
        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationQuery]'] = 'Lissabon';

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
        $user = $this->createUser('unknown@example.com');
        $this->loginUser($user);

        $token = str_repeat('a', 64);

        $this->client->request('GET', '/plan/'.$token);

        self::assertResponseStatusCodeSame(404);
    }

    public function testForeignSessionTokenIsNotFound(): void
    {
        $this->seedDestination();
        $owner = $this->createUser('owner@example.com');
        $this->loginUser($owner);

        $crawler = $this->client->request('GET', '/plan/new');
        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationQuery]'] = 'Lissabon';
        $this->client->submit($form);
        $location = (string) $this->client->getResponse()->headers->get('Location');
        $token = (string) preg_replace('#^/plan/([a-f0-9]{64})$#', '$1', $location);

        $other = $this->createUser('other@example.com');
        $this->loginUser($other);

        $this->client->request('GET', '/plan/'.$token);
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/plan/'.$token.'/status');
        self::assertResponseStatusCodeSame(404);
    }
}
