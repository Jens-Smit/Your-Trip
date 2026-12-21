<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Media\WikimediaCommonsGateway;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class WikimediaCommonsGatewayTest extends TestCase
{
    public function testReturnsImageWithLicenseAndAttribution(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url): MockResponse {
            self::assertSame('GET', $method);
            self::assertStringStartsWith('https://commons.test/w/api.php', $url);

            return new MockResponse(json_encode([
                'query' => [
                    'pages' => [
                        1 => [
                            'imageinfo' => [[
                                'thumburl' => 'https://upload.wikimedia.org/thumb.jpg',
                                'extmetadata' => [
                                    'LicenseShortName' => ['value' => 'CC BY-SA 4.0'],
                                    'Artist' => ['value' => '<a href="https://example.org">Max Mustermann</a>'],
                                ],
                            ]],
                        ],
                    ],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikimediaCommonsGateway($client, new NullLogger(), 'https://commons.test/w/api.php');

        $image = $gateway->findImage('Luebeck', 'Deutschland');

        self::assertNotNull($image);
        self::assertSame('https://upload.wikimedia.org/thumb.jpg', $image->url);
        self::assertSame('CC BY-SA 4.0', $image->license);
        self::assertStringContainsString('Max Mustermann', $image->attribution);
        self::assertStringNotContainsString('<a', $image->attribution, 'Attribution wird als Text ohne HTML gespeichert.');
    }

    public function testSkipsFilesWithoutLicense(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode([
                'query' => [
                    'pages' => [
                        1 => [
                            'imageinfo' => [
                                ['thumburl' => 'https://upload.wikimedia.org/unknown.jpg', 'extmetadata' => []],
                            ],
                        ],
                        2 => [
                            'imageinfo' => [
                                ['thumburl' => 'https://upload.wikimedia.org/ok.jpg', 'extmetadata' => ['LicenseShortName' => ['value' => 'Public domain']]],
                            ],
                        ],
                    ],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikimediaCommonsGateway($client, new NullLogger(), 'https://commons.test/w/api.php');
        $image = $gateway->findImage('Luebeck', 'Deutschland');

        self::assertNotNull($image);
        self::assertSame('Public domain', $image->license);
    }

    public function testReturnsNullOnEmptyResult(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode(['query' => ['pages' => []]], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikimediaCommonsGateway($client, new NullLogger(), 'https://commons.test/w/api.php');

        self::assertNull($gateway->findImage('Nirgendwo', 'Musterland'));
    }

    public function testFindImageByFileTitleResolvesP18Value(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url): MockResponse {
            $query = [];
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            self::assertSame('File:Kiel_hafen.jpg', $query['titles'] ?? null);

            return new MockResponse(json_encode([
                'query' => [
                    'pages' => [
                        1 => [
                            'imageinfo' => [[
                                'thumburl' => 'https://upload.wikimedia.org/kiel.jpg',
                                'extmetadata' => [
                                    'LicenseShortName' => ['value' => 'CC BY-SA 4.0'],
                                    'Artist' => ['value' => 'Foto Ute'],
                                ],
                            ]],
                        ],
                    ],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikimediaCommonsGateway($client, new NullLogger(), 'https://commons.test/w/api.php');
        $image = $gateway->findImageByFileTitle('Kiel_hafen.jpg');

        self::assertNotNull($image);
        self::assertSame('https://upload.wikimedia.org/kiel.jpg', $image->url);
        self::assertSame('CC BY-SA 4.0', $image->license);
    }

    public function testFindImageByCoordinatesUsesGeosearch(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url): MockResponse {
            self::assertStringContainsString('generator=geosearch', $url);
            self::assertStringContainsString('ggscoord=54.321300%7C10.134900', $url);

            return new MockResponse(json_encode([
                'query' => [
                    'pages' => [
                        1 => [
                            'imageinfo' => [[
                                'thumburl' => 'https://upload.wikimedia.org/geo.jpg',
                                'mime' => 'image/jpeg',
                                'extmetadata' => ['LicenseShortName' => ['value' => 'CC BY-SA 4.0'], 'Artist' => ['value' => 'Foto Ems']],
                            ]],
                        ],
                    ],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikimediaCommonsGateway($client, new NullLogger(), 'https://commons.test/w/api.php');
        $image = $gateway->findImageByCoordinates(54.3213, 10.1349);

        self::assertNotNull($image);
        self::assertSame('https://upload.wikimedia.org/geo.jpg', $image->url);
    }

    public function testFindImageByCommonsCategoryStripsPrefix(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url): MockResponse {
            $query = [];
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            self::assertSame('Category:Kiel', $query['gcmtitle'] ?? null);

            return new MockResponse(json_encode([
                'query' => [
                    'pages' => [
                        1 => [
                            'imageinfo' => [[
                                'thumburl' => 'https://upload.wikimedia.org/cat.jpg',
                                'mime' => 'image/jpeg',
                                'extmetadata' => ['LicenseShortName' => ['value' => 'CC BY-SA 4.0'], 'Artist' => ['value' => 'Foto Ada']],
                            ]],
                        ],
                    ],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikimediaCommonsGateway($client, new NullLogger(), 'https://commons.test/w/api.php');
        $image = $gateway->findImageByCommonsCategory('Category:Kiel');

        self::assertNotNull($image);
        self::assertSame('https://upload.wikimedia.org/cat.jpg', $image->url);
    }


    public function testCarriesPageTitleForPlausibilityChecks(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode([
                'query' => [
                    'pages' => [
                        7 => [
                            'title' => 'File:Luebeck Holstentor.jpg',
                            'imageinfo' => [[
                                'thumburl' => 'https://upload.wikimedia.org/holstentor.jpg',
                                'extmetadata' => [
                                    'LicenseShortName' => ['value' => 'CC BY-SA 4.0'],
                                    'Artist' => ['value' => 'Max Mustermann'],
                                ],
                            ]],
                        ],
                    ],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikimediaCommonsGateway($client, new NullLogger(), 'https://commons.test/w/api.php');
        $image = $gateway->findImage('Luebeck', 'Deutschland');

        self::assertNotNull($image);
        self::assertSame('File:Luebeck Holstentor.jpg', $image->title);
    }
}
