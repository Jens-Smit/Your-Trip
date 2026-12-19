<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Routing\Contract\RoutingGatewayInterface;
use App\Routing\Dto\RouteResult;
use App\Routing\OpenRouteServiceGateway;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class OpenRouteServiceGatewayTest extends TestCase
{
    private const string ORS_SUCCESS_JSON = <<<'JSON'
        {
            "features": [
                {
                    "properties": {
                        "summary": {
                            "distance": 1250.4,
                            "duration": 900.5
                        }
                    },
                    "geometry": {
                        "coordinates": [
                            [-9.14, 38.72],
                            [-9.135, 38.715],
                            [-9.13, 38.71]
                        ]
                    }
                }
            ]
        }
        JSON;

    public function testReturnsNullWithoutApiKeyAndMakesNoRequest(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            throw new \LogicException('Ohne API-Key darf keine Anfrage entstehen.');
        });

        $gateway = new OpenRouteServiceGateway($client, new NullLogger(), new ArrayAdapter(), '', 'https://ors.test');

        self::assertNull($gateway->findRoute('walk', 38.72, -9.14, 38.71, -9.13));
    }

    public function testReturnsRouteWithDistanceDurationAndPolyline(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url): MockResponse {
            self::assertSame('GET', $method);
            self::assertStringStartsWith('https://ors.test/v2/directions/foot-walking', $url);
            self::assertStringContainsString('start=-9.14%2C38.72', $url);
            self::assertStringContainsString('end=-9.13%2C38.71', $url);

            return new MockResponse(self::ORS_SUCCESS_JSON);
        });

        $gateway = new OpenRouteServiceGateway($client, new NullLogger(), new ArrayAdapter(), 'test-key', 'https://ors.test');

        $route = $gateway->findRoute('walk', 38.72, -9.14, 38.71, -9.13);

        self::assertInstanceOf(RouteResult::class, $route);
        self::assertSame('ors', $route->source);
        self::assertSame(1250, $route->distanceMeters);
        self::assertSame(901, $route->durationSeconds);
        self::assertSame([[38.72, -9.14], [38.715, -9.135], [38.71, -9.13]], $route->polyline);
    }

    public function testCachesSuccessfulRouteForRepeatedLookups(): void
    {
        $requests = 0;
        $client = new MockHttpClient(static function () use (&$requests): MockResponse {
            ++$requests;

            return new MockResponse(self::ORS_SUCCESS_JSON);
        });

        $gateway = new OpenRouteServiceGateway($client, new NullLogger(), new ArrayAdapter(), 'test-key', 'https://ors.test');

        $first = $gateway->findRoute('walk', 38.72, -9.14, 38.71, -9.13);
        $second = $gateway->findRoute('walk', 38.72, -9.14, 38.71, -9.13);

        self::assertNotNull($first);
        self::assertNotNull($second);
        self::assertSame(1, $requests, 'Positiv-Cache muss die zweite Abfrage bedienen.');
    }

    public function testErrorResponseIsNegativelyCachedForOneDay(): void
    {
        $requests = 0;
        $client = new MockHttpClient(static function () use (&$requests): MockResponse {
            ++$requests;

            return new MockResponse('server error', ['http_code' => 500]);
        });

        $gateway = new OpenRouteServiceGateway($client, new NullLogger(), new ArrayAdapter(), 'test-key', 'https://ors.test');

        self::assertNull($gateway->findRoute('walk', 38.72, -9.14, 38.71, -9.13));
        self::assertNull($gateway->findRoute('walk', 38.72, -9.14, 38.71, -9.13));
        self::assertSame(1, $requests, 'Fehlversuche duerfen keinen Request-Sturm ausloesen (24-h-Negativ-Cache).');
    }

    public function testInvalidJsonIsNegativelyCached(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse('not json');
        });

        $gateway = new OpenRouteServiceGateway($client, new NullLogger(), new ArrayAdapter(), 'test-key', 'https://ors.test');

        self::assertNull($gateway->findRoute('rental_car', 38.72, -9.14, 38.71, -9.13));
    }

    public function testUnknownProfileReturnsNull(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            throw new \LogicException('Unbekannte Profile duerfen keine Anfrage ausloesen.');
        });

        $gateway = new OpenRouteServiceGateway($client, new NullLogger(), new ArrayAdapter(), 'test-key', 'https://ors.test');

        self::assertNull($gateway->findRoute('camel', 38.72, -9.14, 38.71, -9.13));
    }

    public function testGatewayImplementsRoutingPort(): void
    {
        $gateway = new OpenRouteServiceGateway(
            new MockHttpClient(),
            new NullLogger(),
            new ArrayAdapter(),
            'test-key',
            'https://ors.test',
        );

        self::assertInstanceOf(RoutingGatewayInterface::class, $gateway);
    }
}
