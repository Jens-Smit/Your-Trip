<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Place;
use App\Entity\TransitStop;
use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use App\Repository\TripRouteSegmentRepository;
use App\Routing\Dto\RouteResult;
use App\Service\Trip\TripRouteSegmentService;
use App\Tests\Support\FakeRoutingGateway;
use App\Tests\Support\TestDestinationFactory;

/**
 * RI-7: route segments between plan elements are built asynchronously
 * (worker side), idempotent and deterministic; without routing data the
 * air-line display stays. Includes the nearest-transit-stop walking leg.
 */
final class TripRouteSegmentTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        FakeRoutingGateway::reset();
    }

    public function testRegenerateBuildsChainAndTransitWalkSegmentsIdempotently(): void
    {
        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);
        $entityManager->persist($destination);

        $placeA = new Place($destination, 'torre-de-belem', 'Torre de Belem', 'sight', 'Wehrturm.', 38.6916, -9.2160);
        $placeB = new Place($destination, 'alfama', 'Alfama', 'district', 'Altstadt.', 38.7118, -9.1300);
        $entityManager->persist($placeA);
        $entityManager->persist($placeB);

        $stop = new TransitStop($destination, 'node/101', 'Bahnhof Rossio', 'station', 38.7152, -9.1393);
        $entityManager->persist($stop);
        $entityManager->flush();

        FakeRoutingGateway::$routes['walk|38.6916,-9.2160|38.7118,-9.1300'] = new RouteResult(
            'ors',
            5400,
            4200,
            [[38.6916, -9.2160], [38.71, -9.14], [38.7118, -9.1300]],
        );

        $owner = $this->createUser('ri7@example.com');
        $trip = new Trip('Reise nach Lissabon', 2, 0);
        $trip->setUser($owner);
        $trip->setDestination($destination);
        $trip->setMobility('walk');

        $day = new TripDay($trip, 1);
        $first = new TripActivity($day, 'Torre de Belem', 540, 90);
        $first->setPlace($placeA);
        $second = new TripActivity($day, 'Alfama', 780, 120);
        $second->setPlace($placeB);
        $day->addActivity($first);
        $day->addActivity($second);
        $trip->addDay($day);

        $entityManager->persist($trip);
        $entityManager->flush();

        $service = self::getContainer()->get(TripRouteSegmentService::class);
        \assert($service instanceof TripRouteSegmentService);
        $service->regenerateForTrip($trip);

        $repository = self::getContainer()->get(TripRouteSegmentRepository::class);
        \assert($repository instanceof TripRouteSegmentRepository);
        $segments = $repository->findByTrip($trip);

        self::assertCount(2, $segments, 'Eine Ketten-Strecke plus ein Fußweg zur Haltestelle (Torre liegt ausserhalb des 5-km-Umkreises).');

        $chain = array_values(array_filter($segments, static fn ($segment) => $segment->getToActivity() !== null));
        self::assertCount(1, $chain);
        self::assertSame('ors', $chain[0]->getSource());
        self::assertSame(5400, $chain[0]->getDistanceMeters());
        self::assertSame(3, count($chain[0]->getGeometry() ?? []));

        $walks = array_values(array_filter($segments, static fn ($segment) => $segment->getTransitStop() !== null));
        self::assertCount(1, $walks);
        self::assertSame('fallback_air', $walks[0]->getSource(), 'Ohne Fuß-Routing gilt die gekennzeichnete Luftlinien-Schaetzung.');
        $walkStop = $walks[0]->getTransitStop();
        $walkFrom = $walks[0]->getFromActivity();
        self::assertNotNull($walkStop);
        self::assertNotNull($walkFrom);
        self::assertSame('Bahnhof Rossio', $walkStop->getName());
        self::assertSame('Alfama', $walkFrom->getTitle(), 'Der Fußweg gehoert zum naechstgelegenen Planelement.');

        $service->regenerateForTrip($trip);
        self::assertCount(2, $repository->findByTrip($trip), 'Erneute Erzeugung ist idempotent (alte Segmente werden verworfen).');
    }

    public function testRegenerateWithoutMobilityKeepsOnlyTransitWalks(): void
    {
        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);
        $entityManager->persist($destination);

        $placeA = new Place($destination, 'torre-x', 'Torre X', 'sight', 'Turm.', 38.6916, -9.2160);
        $placeB = new Place($destination, 'alfama-x', 'Alfama X', 'district', 'Altstadt.', 38.7118, -9.1300);
        $entityManager->persist($placeA);
        $entityManager->persist($placeB);
        $entityManager->flush();

        $owner = $this->createUser('ri7b@example.com');
        $trip = new Trip('Reise ohne Profil', 2, 0);
        $trip->setUser($owner);
        $trip->setDestination($destination);

        $day = new TripDay($trip, 1);
        $first = new TripActivity($day, 'Torre X', 540, 90);
        $first->setPlace($placeA);
        $second = new TripActivity($day, 'Alfama X', 780, 120);
        $second->setPlace($placeB);
        $day->addActivity($first);
        $day->addActivity($second);
        $trip->addDay($day);

        $entityManager->persist($trip);
        $entityManager->flush();

        $service = self::getContainer()->get(TripRouteSegmentService::class);
        \assert($service instanceof TripRouteSegmentService);
        $service->regenerateForTrip($trip);

        $repository = self::getContainer()->get(TripRouteSegmentRepository::class);
        \assert($repository instanceof TripRouteSegmentRepository);
        self::assertSame([], $repository->findByTrip($trip), 'Ohne Haltestellen und ohne Profil entsteht kein Segment (Luftlinie bleibt).');
    }
}
