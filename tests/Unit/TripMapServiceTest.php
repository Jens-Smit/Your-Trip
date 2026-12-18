<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Accommodation;
use App\Entity\Destination;
use App\Entity\Place;
use App\Service\Trip\TripMapService;
use App\Tests\Support\TestDestinationFactory;
use PHPUnit\Framework\TestCase;

final class TripMapServiceTest extends TestCase
{
    public function testMapContainsMarkersRoutesAndDestinationCenter(): void
    {
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);
        $places = TestDestinationFactory::places($destination);

        $trip = \App\Tests\Support\TripFactoryForTests::tripWithTwoDays($destination, $places[0], $places[1]);
        $accommodation = new Accommodation($destination, 'Testhotel', 'hotel', 38.70, -9.14, 'n/1');
        $gastronomy = new Place($destination, 'testlokal', 'Testlokal', 'restaurant', 'Beschreibung.', 38.72, -9.15);

        $map = (new TripMapService())->buildMap($trip, [$accommodation], [$gastronomy]);

        self::assertTrue($map->hasMarkers());
        self::assertCount(4, $map->markers, 'Je Aktivitaet ein Marker plus Unterkunft und Gastronomie.');

        $kinds = array_map(static fn ($marker) => $marker->kind, $map->markers);
        self::assertContains('activity', $kinds);
        self::assertContains('accommodation', $kinds);
        self::assertContains('gastronomy', $kinds);

        self::assertCount(1, $map->routes, 'Ein Tag mit zwei Orten erzeugt eine Verbindung.');
        self::assertCount(2, $map->routes[0]->points);

        foreach ($map->routes[0]->points as $point) {
            self::assertArrayHasKey('lat', $point);
            self::assertArrayHasKey('lon', $point);
        }

        self::assertTrue($map->hasCenter(), 'Kartenmitte ist das Reiseziel.');
    }

    public function testMapWithoutMarkersStillHasCenter(): void
    {
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);
        $trip = \App\Tests\Support\TripFactoryForTests::tripWithoutPlaces($destination);

        $map = (new TripMapService())->buildMap($trip, [], []);

        self::assertFalse($map->hasMarkers());
        self::assertTrue($map->hasCenter(), 'Die Karte erscheint auch ohne Marker, zentriert auf das Reiseziel.');
    }

    public function testGastronomyPlacesWithWrongCategoryAreIgnored(): void
    {
        $destination = TestDestinationFactory::destination();
        $places = TestDestinationFactory::places($destination);
        $trip = \App\Tests\Support\TripFactoryForTests::tripWithTwoDays($destination, $places[0], $places[1]);
        $notGastronomy = new Place($destination, 'museum-x', 'Museum X', 'museum', 'Beschreibung.', 38.72, -9.15);

        $map = (new TripMapService())->buildMap($trip, [], [$notGastronomy]);

        self::assertCount(2, $map->markers, 'Nur Gastronomie-Kategorien erscheinen als Gastronomie-Marker.');
    }
}
