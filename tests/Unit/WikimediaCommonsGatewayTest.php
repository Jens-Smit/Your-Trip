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
}
