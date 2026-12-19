<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Exception\GeoImportException;
use App\Tests\Support\TestDestinationFactory;
use App\Tourism\Contract\TourismDataGatewayInterface;
use App\Tourism\Dto\ActivityRecord;
use App\Tourism\Dto\PoiRecord;
use App\Tourism\FallbackTourismDataGateway;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class FallbackTourismDataGatewayTest extends TestCase
{
    public function testPrimaryFailureUsesFallbackAndOpensShortCircuit(): void
    {
        $destination = TestDestinationFactory::destination('kiel');
        $destination->setCoordinates(54.3227085, 10.135555);
        $primary = $this->createMock(TourismDataGatewayInterface::class);
        $primary->expects(self::once())->method('findPointsOfInterest')->willThrowException(new GeoImportException('Overpass unavailable'));
        $primary->expects(self::never())->method('findActivities');
        $fallback = $this->createMock(TourismDataGatewayInterface::class);
        $fallback->expects(self::once())->method('findPointsOfInterest')->willReturn([
            new PoiRecord('node/1', 'Museum', 'museum', 54.32, 10.13),
        ]);
        $fallback->expects(self::once())->method('findActivities')->willReturn([
            new ActivityRecord('node/2', 'Sport', 'sports', 54.32, 10.13),
        ]);
        $gateway = new FallbackTourismDataGateway($primary, $fallback, new NullLogger());

        self::assertCount(1, $gateway->findPointsOfInterest($destination, 10));
        self::assertCount(1, $gateway->findActivities($destination, 10));
    }

    public function testHealthyPrimaryIsUsedWithoutFallback(): void
    {
        $destination = TestDestinationFactory::destination('kiel');
        $destination->setCoordinates(54.3227085, 10.135555);
        $primary = $this->createMock(TourismDataGatewayInterface::class);
        $primary->expects(self::once())->method('findActivities')->willReturn([
            new ActivityRecord('node/2', 'Sport', 'sports', 54.32, 10.13),
        ]);
        $fallback = $this->createMock(TourismDataGatewayInterface::class);
        $fallback->expects(self::never())->method('findActivities');
        $gateway = new FallbackTourismDataGateway($primary, $fallback, new NullLogger());

        self::assertCount(1, $gateway->findActivities($destination, 10));
    }
}
