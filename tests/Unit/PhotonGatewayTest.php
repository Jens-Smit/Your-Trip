<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Exception\GeoImportException;
use App\Geo\Dto\CityRecord;
use App\Geo\PhotonGateway;
use App\Photon\PhotonHttpClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class PhotonGatewayTest extends TestCase
{
    public function testFindCityByNameMapsOnlyPlacesAndUsesOpenStreetMapSource(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url): MockResponse {
            self::assertSame('GET', $method);
            self::assertStringContainsString('/api/?', $url);
            self::assertStringContainsString('q=Kiel', $url);

            return new MockResponse(json_encode([
                'features' => [
                    [
                        'properties' => ['osm_key' => 'amenity', 'osm_value' => 'restaurant', 'type' => 'house', 'name' => 'Restaurant', 'countrycode' => 'DE'],
                        'geometry' => ['coordinates' => [10.1, 54.3]],
                    ],
                    [
                        'properties' => ['osm_key' => 'place', 'osm_value' => 'city', 'type' => 'city', 'name' => 'Kiel', 'countrycode' => 'DE', 'population' => 247000],
                        'geometry' => ['coordinates' => [10.135555, 54.3227085]],
                    ],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new PhotonGateway(new PhotonHttpClient($client, 'https://photon.test', 0));
        $city = $gateway->findCityByName('Kiel', 'de');

        self::assertNotNull($city);
        self::assertNull($city->geonamesId);
        self::assertSame(CityRecord::SOURCE_OPENSTREETMAP, $city->sourceKey);
        self::assertSame('Kiel', $city->name);
        self::assertSame('DE', $city->countryIso);
        self::assertSame(54.3227085, $city->latitude);
        self::assertSame(10.135555, $city->longitude);
        self::assertSame(247000, $city->population);
    }

    public function testFindCityByNameFiltersCountry(): void
    {
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse(json_encode([
            'features' => [[
                'properties' => ['osm_key' => 'place', 'osm_value' => 'city', 'type' => 'city', 'name' => 'Kiel', 'countrycode' => 'US'],
                'geometry' => ['coordinates' => [-80.0, 40.0]],
            ]],
        ], JSON_THROW_ON_ERROR)));
        $gateway = new PhotonGateway(new PhotonHttpClient($client, 'https://photon.test', 0));

        self::assertNull($gateway->findCityByName('Kiel', 'DE'));
    }

    public function testInvalidResponseIsTranslated(): void
    {
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse(json_encode(['unexpected' => true], JSON_THROW_ON_ERROR)));
        $gateway = new PhotonGateway(new PhotonHttpClient($client, 'https://photon.test', 0));

        $this->expectException(GeoImportException::class);
        $gateway->findCityByName('Kiel');
    }
}
