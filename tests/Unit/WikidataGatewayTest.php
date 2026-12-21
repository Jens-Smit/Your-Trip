<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Wiki\WikidataGateway;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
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

        $gateway = new WikidataGateway($client, new NullLogger(), new \App\Service\Geo\DistanceCalculator(), 'https://wikidata.test/w/api.php');

        self::assertSame('Q1707', $gateway->findQidByGeonamesId(28660));
    }

    public function testFindQidReturnsNullWithoutMatch(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode(['query' => ['search' => []]], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikidataGateway($client, new NullLogger(), new \App\Service\Geo\DistanceCalculator(), 'https://wikidata.test/w/api.php');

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

        $gateway = new WikidataGateway($client, new NullLogger(), new \App\Service\Geo\DistanceCalculator(), 'https://wikidata.test/w/api.php');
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

        $gateway = new WikidataGateway($client, new NullLogger(), new \App\Service\Geo\DistanceCalculator(), 'https://wikidata.test/w/api.php');

        self::assertNull($gateway->findFacts('Q1'));
    }

    public function testFindFactsRejectsInvalidQid(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            self::fail('Bei ungueltiger Q-ID darf kein Request ausgehen.');
        });

        $gateway = new WikidataGateway($client, new NullLogger(), new \App\Service\Geo\DistanceCalculator(), 'https://wikidata.test/w/api.php');

        self::assertNull($gateway->findFacts('keine-qid'));
    }

    public function testTransportFailureYieldsNull(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse('', ['http_code' => 500]);
        });

        $gateway = new WikidataGateway($client, new NullLogger(), new \App\Service\Geo\DistanceCalculator(), 'https://wikidata.test/w/api.php');

        self::assertNull($gateway->findQidByGeonamesId(28660));
    }

    public function testFindQidByNameNearPicksNearestCandidateWithinRadius(): void
    {
        $requests = 0;
        $client = new MockHttpClient(static function (string $method, string $url) use (&$requests): MockResponse {
            ++$requests;

            if (str_contains($url, 'list=search') && !str_contains($url, 'wbgetentities')) {
                return new MockResponse(json_encode([
                    'query' => ['search' => [['title' => 'Q100'], ['title' => 'Q101']]],
                ], JSON_THROW_ON_ERROR));
            }

            // Erster Kandidat ohne Koordinaten, zweiter mit Treffer nahe der Suche.
            $qid = str_contains($url, 'ids=Q100') ? 'Q100' : 'Q101';
            $coordinates = $qid === 'Q101'
                ? ['P625' => [['mainsnak' => ['datavalue' => ['value' => ['latitude' => 52.5163, 'longitude' => 13.3777]]]]]]
                : [];

            return new MockResponse(json_encode([
                'entities' => [
                    $qid => [
                        'labels' => ['de' => ['value' => $qid]],
                        'claims' => $coordinates,
                    ],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikidataGateway($client, new NullLogger(), new \App\Service\Geo\DistanceCalculator(), 'https://wikidata.test/w/api.php');

        self::assertSame('Q101', $gateway->findQidByNameNear('Brandenburger Tor', 52.5163, 13.3777));
    }

    public function testFindQidByNameNearRejectsDistantCandidates(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url): MockResponse {
            if (str_contains($url, 'list=search') && !str_contains($url, 'wbgetentities')) {
                return new MockResponse(json_encode([
                    'query' => ['search' => [['title' => 'Q200']]],
                ], JSON_THROW_ON_ERROR));
            }

            return new MockResponse(json_encode([
                'entities' => [
                    'Q200' => [
                        'labels' => ['de' => ['value' => 'Gleicher Name anderswo']],
                        'claims' => ['P625' => [['mainsnak' => ['datavalue' => ['value' => ['latitude' => 48.1351, 'longitude' => 11.5820]]]]]],
                    ],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikidataGateway($client, new NullLogger(), new \App\Service\Geo\DistanceCalculator(), 'https://wikidata.test/w/api.php');

        self::assertNull($gateway->findQidByNameNear('Gleicher Name', 52.52, 13.405), 'Kandidaten weiter als 25 km werden verworfen.');
    }

    public function testFindQidByNameNearRejectsEmptyName(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            self::fail('Leerer Name darf keinen Request ausloesen.');
        });

        $gateway = new WikidataGateway($client, new NullLogger(), new \App\Service\Geo\DistanceCalculator(), 'https://wikidata.test/w/api.php');

        self::assertNull($gateway->findQidByNameNear('  ', 52.52, 13.405));
    }


    public function testRepeatedGeonamesLookupsAreServedFromCache(): void
    {
        $calls = 0;
        $client = new MockHttpClient(static function () use (&$calls): MockResponse {
            ++$calls;

            return new MockResponse(json_encode([
                'query' => ['search' => [['title' => 'Q1707']]],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new WikidataGateway($client, new NullLogger(), new \App\Service\Geo\DistanceCalculator(), 'https://wikidata.test/w/api.php', new ArrayAdapter());

        $first = $gateway->findQidByGeonamesId(2824457);
        $second = $gateway->findQidByGeonamesId(2824457);

        self::assertSame('Q1707', $first);
        self::assertNotNull($second);
        self::assertSame($first, $second, 'Phase 3: P1566-Lookups werden 24 h gecacht.');
        self::assertSame(1, $calls);
    }
}
