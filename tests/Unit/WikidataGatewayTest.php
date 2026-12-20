<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Wiki\WikidataGateway;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class WikidataGatewayTest extends TestCase
{
    public function testFindQidByGeonamesId(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url): MockResponse {
            self::assertStringStartsWith('https://wikidata.test/w/api.php', $url);

            return new MockResponse(json_encode([
                'query' => ['search' => [['title' => 'Q1707']]],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikidataGateway($client, new NullLogger(), 'https://wikidata.test/w/api.php');

        self::assertSame('Q1707', $gateway->findQidByGeonamesId(28660));
    }

    public function testFindQidReturnsNullWithoutMatch(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode(['query' => ['search' => []]], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikidataGateway($client, new NullLogger(), 'https://wikidata.test/w/api.php');

        self::assertNull($gateway->findQidByGeonamesId(999999));
    }

    public function testFindFactsMapsClaimsAndSitelinks(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url): MockResponse {
            self::assertStringContainsString('wbgetentities', $url);

            return new MockResponse(json_encode([
                'entities' => [
                    'Q1707' => [
                        'labels' => ['de' => ['value' => 'Kiel']],
                        'descriptions' => ['de' => ['value' => 'Landeshauptstadt von Schleswig-Holstein']],
                        'claims' => [
                            'P856' => [['mainsnak' => ['datavalue' => ['value' => 'https://www.kiel.de/']]]],
                            'P18' => [['mainsnak' => ['datavalue' => ['value' => 'Kiel_hafen.jpg']]]],
                            'P373' => [['mainsnak' => ['datavalue' => ['value' => 'Kiel']]]],
                        ],
                        'sitelinks' => ['dewiki' => ['title' => 'Kiel']],
                    ],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikidataGateway($client, new NullLogger(), 'https://wikidata.test/w/api.php');
        $facts = $gateway->findFacts('Q1707');

        self::assertNotNull($facts);
        self::assertSame('Kiel', $facts->label);
        self::assertSame('Landeshauptstadt von Schleswig-Holstein', $facts->description);
        self::assertSame('https://www.kiel.de/', $facts->website);
        self::assertSame('Kiel_hafen.jpg', $facts->imageFileTitle);
        self::assertSame('Kiel', $facts->commonsCategory);
        self::assertSame('Kiel', $facts->dewikiTitle);
    }

    public function testFindFactsReturnsNullForMissingEntity(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode(['entities' => ['Q1' => ['missing' => '']]], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikidataGateway($client, new NullLogger(), 'https://wikidata.test/w/api.php');

        self::assertNull($gateway->findFacts('Q1'));
    }

    public function testFindFactsRejectsInvalidQid(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            self::fail('Bei ungueltiger Q-ID darf kein Request ausgehen.');
        });

        $gateway = new WikidataGateway($client, new NullLogger(), 'https://wikidata.test/w/api.php');

        self::assertNull($gateway->findFacts('keine-qid'));
    }

    public function testTransportFailureYieldsNull(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse('', ['http_code' => 500]);
        });

        $gateway = new WikidataGateway($client, new NullLogger(), 'https://wikidata.test/w/api.php');

        self::assertNull($gateway->findQidByGeonamesId(28660));
    }
}
