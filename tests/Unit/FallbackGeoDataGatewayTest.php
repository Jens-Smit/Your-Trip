<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Exception\GeoImportException;
use App\Geo\Contract\GeoDataGatewayInterface;
use App\Geo\Dto\CityRecord;
use App\Geo\FallbackGeoDataGateway;
use App\Geo\GeoNamesGateway;
use App\Geo\PhotonGateway;
use App\Photon\PhotonHttpClient;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class FallbackGeoDataGatewayTest extends TestCase
{
    public function testCityLookupFallsBackToPhotonAfterPrimaryFailure(): void
    {
        $primary = $this->createMock(GeoDataGatewayInterface::class);
        $primary->expects(self::once())->method('findCityByName')->willThrowException(new GeoImportException('TLS failure'));
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse(json_encode([
            'features' => [[
                'properties' => ['osm_key' => 'place', 'osm_value' => 'city', 'type' => 'city', 'name' => 'Kiel', 'countrycode' => 'DE'],
                'geometry' => ['coordinates' => [10.135555, 54.3227085]],
            ]],
        ], JSON_THROW_ON_ERROR)));
        $fallback = new PhotonGateway(new PhotonHttpClient($client, 'https://photon.test', 0));
        $gateway = new FallbackGeoDataGateway($primary, $fallback, new NullLogger());

        $city = $gateway->findCityByName('Kiel');

        self::assertNotNull($city);
        self::assertNull($city->geonamesId);
        self::assertSame(CityRecord::SOURCE_OPENSTREETMAP, $city->sourceKey);
    }

    public function testPrimaryResultDoesNotCallFallback(): void
    {
        $expected = new CityRecord(123, 'Kiel', 'DE', 54.3, 10.1, 1000, null);
        $primary = $this->createMock(GeoDataGatewayInterface::class);
        $primary->expects(self::once())->method('findCityByName')->willReturn($expected);
        $client = new MockHttpClient(static function (): MockResponse {
            throw new \LogicException('Must not be called.');
        });
        $fallback = new PhotonGateway(new PhotonHttpClient($client, 'https://photon.test', 0));
        $gateway = new FallbackGeoDataGateway($primary, $fallback, new NullLogger());

        self::assertSame($expected, $gateway->findCityByName('Kiel'));
    }

    public function testMissingGeoNamesUsernameStillAllowsPhotonFallback(): void
    {
        $primary = new GeoNamesGateway(
            new MockHttpClient(static function (): MockResponse {
                throw new \LogicException('Must not be called.');
            }),
            '',
            0,
        );
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse(json_encode([
            'features' => [[
                'properties' => ['osm_key' => 'place', 'osm_value' => 'city', 'type' => 'city', 'name' => 'Kiel', 'countrycode' => 'DE'],
                'geometry' => ['coordinates' => [10.135555, 54.3227085]],
            ]],
        ], JSON_THROW_ON_ERROR)));
        $fallback = new PhotonGateway(new PhotonHttpClient($client, 'https://photon.test', 0));
        $gateway = new FallbackGeoDataGateway($primary, $fallback, new NullLogger());

        $city = $gateway->findCityByName('Kiel');

        self::assertNotNull($city);
        self::assertSame('Kiel', $city->name);
        self::assertSame(CityRecord::SOURCE_OPENSTREETMAP, $city->sourceKey);
    }
}
