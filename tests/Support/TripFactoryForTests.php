<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\Place;
use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use App\Entity\Destination;

/**
 * Small helper to build in-memory trips for unit tests (no database).
 */
final class TripFactoryForTests
{
    public static function tripWithTwoDays(Destination $destination, Place $placeA, Place $placeB): Trip
    {
        $trip = new Trip('Testreise', 2, 0);
        $trip->setDestination($destination);

        $day1 = new TripDay($trip, 1);
        $activity1 = new TripActivity($day1, 'Ort A besuchen', 540, 90);
        $activity1->setPlace($placeA);
        $activity2 = new TripActivity($day1, 'Ort B besuchen', 720, 90);
        $activity2->setPlace($placeB);
        $day1->addActivity($activity1);
        $day1->addActivity($activity2);

        $trip->addDay($day1);

        return $trip;
    }

    public static function tripWithoutPlaces(Destination $destination): Trip
    {
        $trip = new Trip('Testreise ohne Orte', 2, 0);
        $trip->setDestination($destination);

        $day1 = new TripDay($trip, 1);
        $day1->addActivity(new TripActivity($day1, 'Freie Zeit', 540, 120));
        $trip->addDay($day1);

        return $trip;
    }
}
