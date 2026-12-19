<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Accommodation;
use App\Entity\Place;
use App\Repository\TripPlanningSessionRepository;
use App\Tests\Support\TestDestinationFactory;

/**
 * Requirements 2, 3 and 8: the generated draft shows a map of the tour
 * (activities, accommodations, gastronomy, connections) and
 * recommendations for accommodations and gastronomy.
 */
final class PlanResultMapTest extends FunctionalTestCase
{
    public function testResultPageShowsMapAndRecommendations(): void
    {
        $this->loginUser($this->createUser('map@example.com'));

        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $entityManager->persist($destination);

        foreach (TestDestinationFactory::places($destination) as $place) {
            $entityManager->persist($place);
        }

        $accommodation = new Accommodation($destination, 'Hotel Tejo', 'hotel', 38.70, -9.14, 'n/1');
        $accommodation->setAddress('Rua Test 1');
        $entityManager->persist($accommodation);

        $restaurant = new Place($destination, 'restaurante-test', 'Restaurante Test', 'restaurant', 'Beschreibung.', 38.72, -9.15);
        $entityManager->persist($restaurant);

        $entityManager->flush();

        $crawler = $this->client->request('GET', '/plan/new');
        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationQuery]'] = 'Lissabon';
        $form['trip_planning_request[adults]'] = '2';

        $this->client->submit($form);
        $location = (string) $this->client->getResponse()->headers->get('Location');
        $token = (string) preg_replace('#^/plan/([a-f0-9]{64})$#', '$1', $location);

        $this->client->request('GET', '/plan/'.$token);

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();

        self::assertSelectorTextContains('.trip-map', 'Reise-Karte');
        self::assertStringContainsString('id="trip-map"', $content, 'Die Leaflet-Karte wird immer gerendert.');
        self::assertStringContainsString('assets/vendor/leaflet/leaflet.js', $content);
        self::assertStringContainsString('assets/vendor/leaflet/leaflet.css', $content);
        self::assertStringContainsString('OpenStreetMap', $content, 'Kartendaten sind OpenStreetMap (ODbL).');
        self::assertStringContainsString('"kind": "accommodation"', $content);
        self::assertStringContainsString('"kind": "gastronomy"', $content);
        self::assertStringContainsString('"routes":', $content, 'Die Karte enthaelt Verbindungen zwischen den Orten.');
        self::assertStringContainsString('"dayIndex": 1', $content);
        self::assertStringContainsString('Luftlinien', $content, 'Verbindungen sind klar als Schaetzungen gekennzeichnet.');

        self::assertStringContainsString('Empfehlungen am Reiseziel', $content);
        self::assertStringContainsString('Hotel Tejo', $content);
        self::assertStringContainsString('Restaurante Test', $content);

        $repository = self::getContainer()->get(TripPlanningSessionRepository::class);
        \assert($repository instanceof TripPlanningSessionRepository);
        $session = $repository->findOneByToken($token);
        self::assertNotNull($session);
        self::assertTrue($session->usedAi(), 'Der Entwurf wurde mit KI erstellt.');
    }
}
