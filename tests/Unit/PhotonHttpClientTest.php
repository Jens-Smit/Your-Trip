<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Exception\GeoImportException;
use App\Photon\PhotonHttpClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class PhotonHttpClientTest extends TestCase
{
    public function testGetBuildsRepeatedTagQueryAndDecodesJson(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url): MockResponse {
            self::assertSame('GET', $method);
            self::assertStringStartsWith('https://photon.test/reverse?', $url);
            self::assertStringContainsString('lon=10.135555', $url);
            self::assertStringContainsString('osm_tag=tourism%3Amuseum', $url);
            self::assertStringContainsString('osm_tag=leisure%3Asports_centre', $url);

            return new MockResponse(json_encode(['features' => []], JSON_THROW_ON_ERROR));
        });

        $httpClient = new PhotonHttpClient($client, 'https://photon.test/', 0);
        $body = $httpClient->get('/reverse', [
            'lon' => 10.135555,
            'osm_tag' => ['tourism:museum', 'leisure:sports_centre'],
        ]);

        self::assertSame(['features' => []], $body);
    }

    public function testHttpErrorIsTranslated(): void
    {
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse('unavailable', ['http_code' => 503]));
        $httpClient = new PhotonHttpClient($client, 'https://photon.test', 0);

        $this->expectException(GeoImportException::class);
        $httpClient->get('/api/', ['q' => 'Kiel']);
    }

    public function testInvalidJsonIsTranslated(): void
    {
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse('<html>not json</html>'));
        $httpClient = new PhotonHttpClient($client, 'https://photon.test', 0);

        $this->expectException(GeoImportException::class);
        $httpClient->get('/api/', ['q' => 'Kiel']);
    }
}
