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
    public function testMapContainsMarkersAndRoutes(): void
    {
        $destination = TestDestinationFactory::destination();
        $places = TestDestinationFactory::places($destination);

        $trip = \App\Tests\Support\TripFactoryForTests::tripWithTwoDays($destination, $places[0], $places[1]);
        $accommodation = new Accommodation($destination, 'Testhotel', 'hotel', 38.70, -9.14, 'n/1');
        $gastronomy = new Place($destination, 'testlokal', 'Testlokal', 'restaurant', 'Beschreibung.', 38.72, -9.15);

        $map = (new TripMapService())->buildMap($trip, [$accommodation], [$gastronomy]);

        self::assertTrue($map->hasMarkers);
        self::assertCount(4, $map->markers, 'Je Aktivitaet ein Marker plus Unterkunft und Gastronomie.');

        $kinds = array_map(static fn ($marker) => $marker->kind, $map->markers);
        self::assertContains('activity', $kinds);
        self::assertContains('accommodation', $kinds);
        self::assertContains('gastronomy', $kinds);

        self::assertCount(1, $map->routes, 'Ein Tag mit zwei Orten erzeugt eine Verbindung.');
        self::assertCount(2, $map->routes[0]->points);

        foreach ($map->markers as $marker) {
            self::assertGreaterThanOrEqual(0.0, $marker->x);
            self::assertLessThanOrEqual(800.0, $marker->x);
            self::assertGreaterThanOrEqual(0.0, $marker->y);
            self::assertLessThanOrEqual(500.0, $marker->y);
        }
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
