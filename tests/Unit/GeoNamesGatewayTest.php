<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Exception\GeoImportException;
use App\Geo\GeoNamesGateway;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class GeoNamesGatewayTest extends TestCase
{
    public function testFindCitiesMapsGeonamesEntries(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url): MockResponse {
            self::assertStringContainsString('searchJSON', $url);
            self::assertStringContainsString('country=DE', $url);

            return new MockResponse(json_encode([
                'geonames' => [
                    [
                        'geonameId' => 2879139,
                        'name' => 'Luebeck',
                        'countryCode' => 'DE',
                        'lat' => '53.8656',
                        'lng' => '10.6846',
                        'population' => 216253,
                        'adminId1' => 32622001,
                    ],
                    [
                        'geonameId' => 2935521,
                        'name' => 'Berlin',
                        'countryCode' => 'DE',
                        'lat' => '52.5167',
                        'lng' => '13.3833',
                        'population' => 3426354,
                    ],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new GeoNamesGateway($client, new NullLogger(), 'demo', 0);
        $cities = $gateway->findCities('DE', 100000);

        self::assertCount(2, $cities);
        self::assertSame(2879139, $cities[0]->geonamesId);
        self::assertSame('Luebeck', $cities[0]->name);
        self::assertSame(53.8656, $cities[0]->latitude);
        self::assertSame(10.6846, $cities[0]->longitude);
        self::assertSame(216253, $cities[0]->population);
        self::assertSame(32622001, $cities[0]->admin1GeonamesId);
    }

    public function testFindCitiesFiltersBelowPopulationThreshold(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode([
                'geonames' => [
                    ['geonameId' => 1, 'name' => 'Kleindorf', 'countryCode' => 'DE', 'lat' => '1', 'lng' => '2', 'population' => 500],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new GeoNamesGateway($client, new NullLogger(), 'demo', 0);
        self::assertSame([], $gateway->findCities('DE', 15000));
    }

    public function testFindCityByNamePrefersPopulatedMatch(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode([
                'geonames' => [
                    ['geonameId' => 10, 'name' => 'Luebeck', 'countryCode' => 'DE', 'lat' => '53', 'lng' => '10', 'population' => 216253],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new GeoNamesGateway($client, new NullLogger(), 'demo', 0);
        $city = $gateway->findCityByName('Luebeck', 'DE');

        self::assertNotNull($city);
        self::assertSame(10, $city->geonamesId);
        self::assertSame('DE', $city->countryIso);
    }

    public function testApiErrorStatusIsTranslated(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode([
                'status' => ['message' => 'the daily limit of 30000 credits for demo has been exceeded'],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new GeoNamesGateway($client, new NullLogger(), 'demo', 0);

        $this->expectException(GeoImportException::class);
        $gateway->findCountries('EU');
    }

    public function testMissingUsernameIsRejected(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            throw new \LogicException('Must not be called.');
        });

        $gateway = new GeoNamesGateway($client, new NullLogger(), '', 0);

        $this->expectException(GeoImportException::class);
        $gateway->findCountries('EU');
    }
}
