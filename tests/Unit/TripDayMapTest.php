<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use App\Service\Trip\TripMapService;
use App\Tests\Support\TestDestinationFactory;
use PHPUnit\Framework\TestCase;

/**
 * Tageskarte: buildDayMap() liefert ausschließlich die Marker und die
 * Route des angeforderten Tags (Nutzerwunsch "jeder Tag sollte eine Map
 * mit der Tages-Tour und den Aktivitäten und Orten des Tages haben").
 */
final class TripDayMapTest extends TestCase
{
    public function testDayMapContainsOnlyThatDaysMarkersAndRoute(): void
    {
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);
        $places = TestDestinationFactory::places($destination);

        $trip = new Trip('Testreise', 2, 0);
        $trip->setDestination($destination);

        $day1 = new TripDay($trip, 1);
        $activity1 = new TripActivity($day1, 'Ort A besuchen', 540, 90);
        $activity1->setPlace($places[0]);
        $activity2 = new TripActivity($day1, 'Ort B besuchen', 720, 90);
        $activity2->setPlace($places[1]);
        $day1->addActivity($activity1);
        $day1->addActivity($activity2);
        $trip->addDay($day1);

        $day2 = new TripDay($trip, 2);
        $activity3 = new TripActivity($day2, 'Ort A nochmal', 600, 60);
        $activity3->setPlace($places[0]);
        $day2->addActivity($activity3);
        $trip->addDay($day2);

        $map = (new TripMapService())->buildDayMap($trip, $day2);

        self::assertTrue($map->hasMarkers());
        self::assertCount(1, $map->markers, 'Nur die Aktivitäten des Tags erscheinen als Marker.');
        self::assertSame([], $map->routes, 'Ein Tag mit nur einem Ort hat keine Routenverbindung.');
        self::assertTrue($map->hasCenter());

        $day1Map = (new TripMapService())->buildDayMap($trip, $day1);
        self::assertCount(2, $day1Map->markers);
        self::assertCount(1, $day1Map->routes, 'Die Tages-Tour wird als eigene Route geliefert.');
        self::assertSame(1, $day1Map->routes[0]->dayIndex);
    }

    public function testDayMapRoutesCarryTheTripsMobility(): void
    {
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);
        $places = TestDestinationFactory::places($destination);

        $trip = new Trip('Testreise', 2, 0);
        $trip->setDestination($destination);
        $trip->setMobility('rental_car');

        $day = new TripDay($trip, 1);
        $activity1 = new TripActivity($day, 'Ort A besuchen', 540, 90);
        $activity1->setPlace($places[0]);
        $activity2 = new TripActivity($day, 'Ort B besuchen', 720, 90);
        $activity2->setPlace($places[1]);
        $day->addActivity($activity1);
        $day->addActivity($activity2);
        $trip->addDay($day);

        $map = (new TripMapService())->buildDayMap($trip, $day);

        self::assertCount(1, $map->routes);
        self::assertSame('rental_car', $map->routes[0]->mobility, 'Die Tagesroute trägt das Verkehrsmittel der Reise.');
    }

    public function testDayMapWithoutPlacesHasNoRouteButCenter(): void
    {
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);

        $trip = new Trip('Testreise ohne Orte', 2, 0);
        $trip->setDestination($destination);
        $day = new TripDay($trip, 1);
        $day->addActivity(new TripActivity($day, 'Freie Zeit', 540, 120));
        $trip->addDay($day);

        $map = (new TripMapService())->buildDayMap($trip, $day);

        self::assertFalse($map->hasMarkers());
        self::assertSame([], $map->routes);
        self::assertTrue($map->hasCenter());
    }
}
