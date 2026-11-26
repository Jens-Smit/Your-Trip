<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Destination;
use App\Entity\Place;
use App\Service\Geo\DistanceCalculator;
use PHPUnit\Framework\TestCase;

final class DistanceCalculatorTest extends TestCase
{
    public function testDistanceIsZeroForIdenticalPoints(): void
    {
        $calculator = new DistanceCalculator();

        self::assertSame(0.0, $calculator->distance(50.0, 8.0, 50.0, 8.0));
    }

    public function testKnownDistanceBetweenCities(): void
    {
        $calculator = new DistanceCalculator();

        $distance = $calculator->distance(52.5200, 13.4050, 48.1351, 11.5820);

        self::assertSame(504.0, round($distance, 0));
    }

    public function testDistanceBetweenPlaces(): void
    {
        $destination = new Destination('berlin', 'Berlin', 'Deutschland', 't', 'd', 's', 3);
        $a = new Place($destination, 'a', 'A', 'sight', 'd', 52.5200, 13.4050);
        $b = new Place($destination, 'b', 'B', 'sight', 'd', 52.5300, 13.4150);

        $calculator = new DistanceCalculator();

        self::assertGreaterThan(0.5, $calculator->distanceBetweenPlaces($a, $b));
        self::assertLessThan(3.0, $calculator->distanceBetweenPlaces($a, $b));
    }

    public function testEstimatedTravelMinutes(): void
    {
        $calculator = new DistanceCalculator();

        self::assertSame(0, $calculator->estimatedTravelMinutes(0.0));
        self::assertSame(30, $calculator->estimatedTravelMinutes(30.0));
    }
}
