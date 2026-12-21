<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Exception\GeoImportException;
use App\Geo\GeoNamesGateway;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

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

        $gateway = new GeoNamesGateway($client, 'demo', 0);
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

        $gateway = new GeoNamesGateway($client, 'demo', 0);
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

        $gateway = new GeoNamesGateway($client, 'demo', 0);
        $city = $gateway->findCityByName('Luebeck', 'DE');

        self::assertNotNull($city);
        self::assertSame(10, $city->geonamesId);
        self::assertSame('DE', $city->countryIso);
    }

    public function testApiErrorStatusIsTranslatedWithProviderCode(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode([
                'status' => [
                    'message' => 'the daily limit of 30000 credits for demo has been exceeded',
                    'value' => 18,
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new GeoNamesGateway($client, 'demo', 0);

        try {
            $gateway->findCountries('EU');
            self::fail('Expected GeoImportException.');
        } catch (GeoImportException $exception) {
            self::assertSame(GeoImportException::CODE_DAILY_LIMIT, $exception->providerCode());
            self::assertSame('geonames', $exception->provider());
            self::assertTrue($exception->isQuotaExceeded());
            self::assertFalse($exception->isRetryable());
        }
    }

    public function testAuthorizationErrorIsNotRetryableAndNeverLeaksTheUsername(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode([
                'status' => [
                    'message' => 'user does not exist',
                    'value' => 10,
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new GeoNamesGateway($client, 'secret-username', 0);

        try {
            $gateway->findCountries('EU');
            self::fail('Expected GeoImportException.');
        } catch (GeoImportException $exception) {
            self::assertSame(GeoImportException::CODE_AUTHORIZATION, $exception->providerCode());
            self::assertTrue($exception->isAuthenticationError());
            self::assertFalse($exception->isRetryable());
            self::assertStringNotContainsString('secret-username', $exception->getMessage());
        }
    }

    public function testDatabaseTimeoutAndOverloadRemainRetryable(): void
    {
        foreach ([[13, GeoImportException::CODE_DATABASE_TIMEOUT], [22, GeoImportException::CODE_SERVER_OVERLOADED]] as [$rawCode, $expected]) {
            $client = new MockHttpClient(static fn (): MockResponse => new MockResponse(json_encode([
                'status' => ['message' => 'provider issue', 'value' => $rawCode],
            ], JSON_THROW_ON_ERROR)));

            $gateway = new GeoNamesGateway($client, 'demo', 0);

            try {
                $gateway->findRegions('DE');
                self::fail('Expected GeoImportException.');
            } catch (GeoImportException $exception) {
                self::assertSame($expected, $exception->providerCode());
                self::assertTrue($exception->isRetryable());
            }
        }
    }

    public function testSharedHourlyBudgetStopsRequestsAcrossWorkers(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode(['geonames' => []], JSON_THROW_ON_ERROR));
        });

        $limiter = new RateLimiterFactory(
            ['id' => 'geonames', 'policy' => 'fixed_window', 'limit' => 1, 'interval' => '1 hour'],
            new InMemoryStorage(),
        );
        $gateway = new GeoNamesGateway($client, 'demo', 0, $limiter);

        self::assertSame([], $gateway->findCountries('EU'));

        $this->expectException(GeoImportException::class);
        try {
            $gateway->findRegions('DE');
        } catch (GeoImportException $exception) {
            self::assertTrue($exception->isQuotaExceeded());
            self::assertFalse($exception->isRetryable());

            throw $exception;
        }
    }

    public function testMissingUsernameIsRejected(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            throw new \LogicException('Must not be called.');
        });

        $gateway = new GeoNamesGateway($client, '', 0);

        try {
            $gateway->findCountries('EU');
            self::fail('Expected GeoImportException.');
        } catch (GeoImportException $exception) {
            self::assertTrue($exception->isAuthenticationError());
            self::assertFalse($exception->isRetryable());
            self::assertStringContainsString('GEONAMES_USERNAME', $exception->getMessage());
        }
    }
}
