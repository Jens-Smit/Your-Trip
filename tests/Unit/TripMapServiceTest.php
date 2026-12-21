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

    public function testMealAndLodgingAppearWithOwnMarkerKinds(): void
    {
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);
        $restaurant = new Place($destination, 'lokal-ri', 'Lokal am Kai', 'restaurant', 'Gasthaus.', 38.73, -9.15);

        $trip = \App\Tests\Support\TripFactoryForTests::tripWithTwoDays($destination, $restaurant, $restaurant);
        $day = $trip->getDays()->first();
        \assert($day instanceof \App\Entity\TripDay);
        $meal = new \App\Entity\TripActivity($day, 'Lokal am Kai', 1140, 90);
        $meal->setKind(\App\Entity\TripActivity::KIND_MEAL);
        $meal->setPlace($restaurant);
        $day->addActivity($meal);

        $lodgingAccommodation = new Accommodation($destination, 'Hotel Aurora', 'hotel', 38.72, -9.14, 'n/2');
        $lodging = new \App\Entity\TripLodging($trip, $lodgingAccommodation, 1, 3);
        $lodging->setEstimatedCostMinor(15000);
        $trip->addLodging($lodging);

        $map = (new TripMapService())->buildMap($trip, [$lodgingAccommodation], []);

        $mealMarkers = array_values(array_filter($map->markers, static fn ($marker) => $marker->kind === 'meal'));
        $lodgingMarkers = array_values(array_filter($map->markers, static fn ($marker) => $marker->kind === 'lodging'));

        self::assertCount(1, $mealMarkers, 'Mahlzeiten erhalten einen eigenen Marker-Typ.');
        self::assertCount(1, $lodgingMarkers, 'Die uebernommene Unterkunft wird als eigener Marker-Typ angezeigt.');
        self::assertSame('Tag 1 bis Tag 3', $lodgingMarkers[0]->note, 'Marker zeigt den Aufenthaltszeitraum.');
    }
    public function testSightsAppearAsOwnMarkerKind(): void
    {
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);
        $places = TestDestinationFactory::places($destination);
        $trip = \App\Tests\Support\TripFactoryForTests::tripWithTwoDays($destination, $places[0], $places[1]);

        $museum = new Place($destination, 'museum-kiel', 'Kieler Museum', 'museum', 'Beschreibung.', 38.73, -9.14);
        $castle = new Place($destination, 'schloss-x', 'Schloss X', 'castle', 'Beschreibung.', 38.74, -9.15);

        $map = (new TripMapService())->buildMap($trip, [], [], [], [], [$museum, $castle]);

        $sightMarkers = array_values(array_filter($map->markers, static fn ($marker) => $marker->kind === 'sight'));
        self::assertCount(2, $sightMarkers, 'Sehenswürdigkeiten erhalten eigene Marker.');
        self::assertSame('Museum', $sightMarkers[0]->note, 'Marker zeigt die deutsche Kategorie-Bezeichnung.');
        self::assertSame('Schloss', $sightMarkers[1]->note, 'Marker zeigt die deutsche Kategorie-Bezeichnung.');
    }

    public function testTransitStopsFormOwnHiddenLayer(): void
    {
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);
        $trip = \App\Tests\Support\TripFactoryForTests::tripWithTwoDays($destination, TestDestinationFactory::places($destination)[0], TestDestinationFactory::places($destination)[1]);

        $stop = new \App\Entity\TransitStop($destination, 'node/101', 'Bahnhof Rossio', 'station', 38.7152, -9.1393);
        $stop->setLines('V');

        $map = (new TripMapService())->buildMap($trip, [], [], [$stop]);

        self::assertTrue($map->hasTransitStops());
        self::assertCount(1, $map->transitStops);
        self::assertSame('transit', $map->transitStops[0]->kind);
        self::assertSame('Bahnhof Rossio', $map->transitStops[0]->label);
        self::assertSame('V', $map->transitStops[0]->note);
        self::assertFalse(array_map(static fn ($marker) => $marker->kind, $map->markers) === ['transit'], 'Haltestellen liegen nicht in der Standard-Marker-Ebene.');
    }
    public function testRoutedDayUsesSegmentGeometryInsteadOfAirLine(): void
    {
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);
        $places = TestDestinationFactory::places($destination);

        $trip = \App\Tests\Support\TripFactoryForTests::tripWithTwoDays($destination, $places[0], $places[1]);
        $day = $trip->getDays()->first();
        \assert($day instanceof \App\Entity\TripDay);
        $activities = $day->getActivities()->toArray();
        \assert($activities[0] instanceof \App\Entity\TripActivity && $activities[1] instanceof \App\Entity\TripActivity);

        $segment = new \App\Entity\TripRouteSegment($day, 'walk', 3200, 2400, \App\Entity\TripRouteSegment::SOURCE_ORS);
        $segment->setFromActivity($activities[0]);
        $segment->setToActivity($activities[1]);
        $segment->setGeometry([[38.6916, -9.2160], [38.70, -9.18], [38.7118, -9.1300]]);

        $map = (new TripMapService())->buildMap($trip, [], [], [], [$segment]);

        self::assertCount(1, $map->routes);
        $route = $map->routes[0];
        self::assertSame('ors', $route->source);
        self::assertSame(3200, $route->distanceMeters);
        self::assertSame(2400, $route->durationSeconds);
        self::assertCount(3, $route->points, 'Die echte Geometrie ersetzt die Luftlinie.');
        self::assertTrue($map->hasRoutedRoutes());
    }

    public function testAirLineStaysWithoutSegments(): void
    {
        $destination = TestDestinationFactory::destination();
        $destination->setCoordinates(38.72, -9.14);
        $places = TestDestinationFactory::places($destination);
        $trip = \App\Tests\Support\TripFactoryForTests::tripWithTwoDays($destination, $places[0], $places[1]);

        $map = (new TripMapService())->buildMap($trip, [], []);

        self::assertCount(1, $map->routes);
        self::assertNull($map->routes[0]->source);
        self::assertFalse($map->hasRoutedRoutes());
    }
}
