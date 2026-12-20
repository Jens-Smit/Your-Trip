<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Wiki\WikipediaGateway;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class WikipediaGatewayTest extends TestCase
{
    public function testFindExtractReturnsLeadParagraph(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url): MockResponse {
            self::assertStringStartsWith('https://de.wikipedia.test/w/api.php', $url);

            return new MockResponse(json_encode([
                'query' => [
                    'pages' => [
                        123 => ['extract' => 'Kiel ist die Landeshauptstadt von Schleswig-Holstein.'],
                    ],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikipediaGateway($client, new NullLogger(), 'https://de.wikipedia.test/w/api.php');

        self::assertSame('Kiel ist die Landeshauptstadt von Schleswig-Holstein.', $gateway->findExtract('Kiel'));
    }

    public function testMissingArticleYieldsNull(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode(['query' => ['pages' => []]], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikipediaGateway($client, new NullLogger(), 'https://de.wikipedia.test/w/api.php');

        self::assertNull($gateway->findExtract('Gibt es nicht'));
    }

    public function testEmptyTitleIsRejectedWithoutRequest(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            self::fail('Leerer Titel darf keinen Request ausloesen.');
        });

        $gateway = new WikipediaGateway($client, new NullLogger(), 'https://de.wikipedia.test/w/api.php');

        self::assertNull($gateway->findExtract('  '));
    }
}
