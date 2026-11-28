<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Geo\Dto\CityRecord;
use App\Repository\TripPlanningSessionRepository;
use App\Tests\Support\FakeGeoDataGateway;

/**
 * Verifies that a trip can be planned to any European destination by free
 * text, without manual data maintenance: the destination is resolved,
 * created on demand, enriched asynchronously and used for the AI planning
 * even without any pre-existing tourist data.
 */
final class PlanDestinationQueryTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $gateway = self::getContainer()->get(FakeGeoDataGateway::class);
        \assert($gateway instanceof FakeGeoDataGateway);
        $gateway->reset();
        $gateway->addCity(new CityRecord(2879139, 'Luebeck', 'DE', 53.8656, 10.6846, 216253, null));
    }

    public function testTripCanBePlannedToUnknownDestinationByFreeText(): void
    {
        $crawler = $this->client->request('GET', '/plan/new');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationQuery]'] = 'Luebeck';
        $form['trip_planning_request[adults]'] = '2';
        $form['trip_planning_request[mobility]'] = 'public_transport';

        $this->client->submit($form);

        self::assertResponseRedirects();
        $location = (string) $this->client->getResponse()->headers->get('Location');
        $token = (string) preg_replace('#^/plan/([a-f0-9]{64})$#', '$1', $location);

        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Dein Reiseentwurf');

        $sessionRepository = self::getContainer()->get(TripPlanningSessionRepository::class);
        \assert($sessionRepository instanceof TripPlanningSessionRepository);
        $session = $sessionRepository->findOneByToken($token);

        self::assertNotNull($session);
        self::assertSame('luebeck', $session->getDestinationSlug());
        self::assertSame('completed', $session->getStatus(), 'Planung funktioniert auch ohne touristische Zusatzdaten.');
    }

    public function testUnresolvableFreeTextQueryShowsError(): void
    {
        $crawler = $this->client->request('GET', '/plan/new');

        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationQuery]'] = 'Nirgendwo';

        $this->client->submit($form);

        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-error', 'nicht verfuegbar');
    }
}
