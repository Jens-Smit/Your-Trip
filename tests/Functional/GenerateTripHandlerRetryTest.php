<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\ActivityRepository;
use App\Repository\PlaceRepository;
use App\Repository\TripPlanningSessionRepository;
use App\Tests\Support\FakeTourismDataGateway;
use App\Tests\Support\TestDestinationFactory;
use App\Tourism\Dto\ActivityRecord;
use App\Tourism\Dto\PoiRecord;

/**
 * M1: trip generation waits for the destination enrichment. A session
 * whose destination has no usable content yet is postponed and retried;
 * a late enrichment lets the plan complete, while a permanently empty
 * destination fails transparently after the retries.
 */
final class GenerateTripHandlerRetryTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        FakeTourismDataGateway::reset();
        $gateway = self::getContainer()->get(FakeTourismDataGateway::class);
        \assert($gateway instanceof FakeTourismDataGateway);
    }

    protected function tearDown(): void
    {
        // Der Gateway-Zustand ist statisch und wird von spaeteren Testklassen
        // ohne eigenes Reset gelesen (z. B. PlanDestinationQueryTest); ein
        // hier aktivierter Fehler-Modus wuerde deren Anreicherung blockieren.
        FakeTourismDataGateway::reset();

        parent::tearDown();
    }

    public function testSessionCompletesWhenEnrichmentArrivesDuringRetries(): void
    {
        $destination = TestDestinationFactory::destination('luebeck');
        $destination->setName('Luebeck');
        $destination->setCoordinates(53.8656, 10.6846);
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        FakeTourismDataGateway::$pois = [
            new PoiRecord('node/1', 'Holstentor', 'sight', 53.8656, 10.6846),
        ];
        FakeTourismDataGateway::$activities = [
            new ActivityRecord('node/2', 'Travemuender Strandspaziergang', 'water_sports', 53.96, 10.87),
        ];
        // Der erste Anreicherungslauf (vom Resolver angestoßen) schlägt
        // fehl; erst der erneute Versuch aus dem GenerateTripHandler
        // liefert Daten, sodass die Planung im zweiten Versuch läuft.
        FakeTourismDataGateway::$failingCalls = 1;

        $this->loginUser($this->createUser('retry-late@example.com'));

        $crawler = $this->client->request('GET', '/plan/new');
        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationQuery]'] = 'Luebeck';
        $this->client->submit($form);

        self::assertResponseRedirects();
        $location = (string) $this->client->getResponse()->headers->get('Location');
        $token = (string) preg_replace('#^/plan/([a-f0-9]{64})$#', '$1', $location);

        $sessionRepository = self::getContainer()->get(TripPlanningSessionRepository::class);
        \assert($sessionRepository instanceof TripPlanningSessionRepository);
        $session = $sessionRepository->findOneByToken($token);
        self::assertNotNull($session);

        self::assertSame('completed', $session->getStatus(), 'Die Planung muss nach erfolgter Anreicherung abgeschlossen werden.');
        self::assertNotNull($session->getTrip());
        self::assertNull($session->getMessage());

        $placeRepository = self::getContainer()->get(PlaceRepository::class);
        \assert($placeRepository instanceof PlaceRepository);
        self::assertSame(1, $placeRepository->countForDestination($destination));

        $activityRepository = self::getContainer()->get(ActivityRepository::class);
        \assert($activityRepository instanceof ActivityRepository);
        // 1 OSM-Aktivität + 2 KI-geseedete Vorschläge (M4, Minimum 3).
        self::assertSame(3, $activityRepository->countForDestination($destination));
    }

    public function testSessionFailsTransparentlyWhenContentNeverArrives(): void
    {
        $destination = TestDestinationFactory::destination('luebeck');
        $destination->setName('Luebeck');
        $destination->setCoordinates(53.8656, 10.6846);
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        FakeTourismDataGateway::$fail = true;

        $this->loginUser($this->createUser('retry-never@example.com'));

        $crawler = $this->client->request('GET', '/plan/new');
        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationQuery]'] = 'Luebeck';
        $this->client->submit($form);

        self::assertResponseRedirects();
        $location = (string) $this->client->getResponse()->headers->get('Location');
        $token = (string) preg_replace('#^/plan/([a-f0-9]{64})$#', '$1', $location);

        $sessionRepository = self::getContainer()->get(TripPlanningSessionRepository::class);
        \assert($sessionRepository instanceof TripPlanningSessionRepository);
        $session = $sessionRepository->findOneByToken($token);
        self::assertNotNull($session);

        self::assertSame('failed', $session->getStatus(), 'Nach allen Wiederholungen muss die Session transparent fehlschlagen.');
        self::assertNull($session->getTrip());
        self::assertStringContainsString('Datenanreicherung', (string) $session->getMessage());

        // Der Status-Endpunkt meldet den konkreten Grund (M5).
        $this->client->request('GET', '/plan/'.$token.'/status');
        self::assertResponseIsSuccessful();
        $json = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($json);
        self::assertSame('failed', $json['status'] ?? null);
        self::assertNotNull($json['message'] ?? null);
    }
}
