<?php

declare(strict_types=1);

namespace App\Wiki;

use App\Service\Geo\DistanceCalculator;
use App\Wiki\Contract\WikidataGatewayInterface;
use App\Wiki\Dto\WikidataFacts;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Adapter for the Wikidata API (https://www.wikidata.org/w/api.php).
 *
 * Wikidata facts are licensed CC0, so no attribution is required. Only
 * properties actually present on the entity are read (P1566 reverse lookup,
 * labels/descriptions, P856 website, P18 lead image, P373 Commons category,
 * de.wikipedia sitelink); nothing is invented.
 */
final class WikidataGateway implements WikidataGatewayInterface
{
    private const string USER_AGENT = 'YourTrip/1.0 (contact: info@yourtrip.eu)';
    /** Maximaler Suchradius (km) fuer den Namens-Proximitaets-Fallback. */
    private const float NAME_SEARCH_RADIUS_KM = 25.0;
    private const int NAME_SEARCH_CANDIDATES = 5;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        private readonly DistanceCalculator $distanceCalculator,
        #[Autowire(env: 'WIKIDATA_API_ENDPOINT')]
        private readonly string $endpoint = 'https://www.wikidata.org/w/api.php',
        #[Autowire(service: 'cache.app')]
        private readonly ?CacheInterface $cache = null,
    ) {
    }

    public function findQidByGeonamesId(int $geonamesId): ?string
    {
        // Phase 3: P1566-Anker sind stabil; identische Lookups 24 h cachen.
        if ($this->cache === null) {
            return $this->fetchQidByGeonamesId($geonamesId);
        }

        $key = 'wikidata.qid.geonames.'.$geonamesId;
        $cached = $this->cache->get($key, function (ItemInterface $item) use ($geonamesId): string {
            $qid = $this->fetchQidByGeonamesId($geonamesId);
            $item->expiresAfter($qid !== null ? 86400 : 3600);

            return $qid ?? '';
        });

        return $cached === '' ? null : $cached;
    }

    private function fetchQidByGeonamesId(int $geonamesId): ?string
    {
        $decoded = $this->request([
            'action' => 'query',
            'format' => 'json',
            'list' => 'search',
            'srsearch' => sprintf('haswbstatement:P1566=%d', $geonamesId),
            'srnamespace' => 0,
            'srlimit' => 1,
        ]);

        $query = is_array($decoded) ? ($decoded['query'] ?? null) : null;
        $search = is_array($query) ? ($query['search'] ?? null) : null;

        if (!is_array($search) || $search === []) {
            return null;
        }

        $title = is_array($search[0]) ? ($search[0]['title'] ?? null) : null;

        return is_string($title) && preg_match('/^Q\d+$/', $title) === 1 ? $title : null;
    }

    public function findFacts(string $qid): ?WikidataFacts
    {
        if (preg_match('/^Q\d+$/', $qid) !== 1) {
            return null;
        }

        // Phase 3: Fakten zu einer Q-ID aendern sich selten; 24 h cachen.
        if ($this->cache !== null) {
            return $this->cache->get('wikidata.facts.'.mb_strtolower($qid), function (ItemInterface $item) use ($qid): ?WikidataFacts {
                $item->expiresAfter(86400);

                return $this->fetchFacts($qid);
            });
        }

        return $this->fetchFacts($qid);
    }

    private function fetchFacts(string $qid): ?WikidataFacts
    {
        $decoded = $this->request([
            'action' => 'wbgetentities',
            'format' => 'json',
            'ids' => $qid,
            'languages' => 'de',
            'props' => 'labels|descriptions|claims|sitelinks',
        ]);

        $entities = is_array($decoded) ? ($decoded['entities'] ?? null) : null;
        $entity = is_array($entities) ? ($entities[$qid] ?? null) : null;

        if (!is_array($entity) || ($entity['missing'] ?? null) !== null) {
            return null;
        }

        $labelValue = $this->languageValue($entity['labels'] ?? null);
        $descriptionValue = $this->languageValue($entity['descriptions'] ?? null);
        $claims = is_array($entity['claims'] ?? null) ? $entity['claims'] : [];

        $sitelinks = is_array($entity['sitelinks'] ?? null) ? $entity['sitelinks'] : [];
        $dewiki = is_array($sitelinks['dewiki'] ?? null) ? $sitelinks['dewiki'] : [];
        $dewikiTitle = is_string($dewiki['title'] ?? null) ? $dewiki['title'] : null;

        [$latitude, $longitude] = $this->claimCoordinates($claims);

        return new WikidataFacts(
            $qid,
            $labelValue,
            $descriptionValue,
            $this->claimString($claims, 'P856'),
            $this->claimString($claims, 'P18'),
            $this->claimString($claims, 'P373'),
            $dewikiTitle,
            $latitude,
            $longitude,
        );
    }

    public function findQidByNameNear(string $name, float $latitude, float $longitude): ?string
    {
        $trimmed = trim($name);

        if ($trimmed === '') {
            return null;
        }

        $decoded = $this->request([
            'action' => 'query',
            'format' => 'json',
            'list' => 'search',
            'srsearch' => $trimmed,
            'srnamespace' => 0,
            'srlimit' => self::NAME_SEARCH_CANDIDATES,
        ]);

        $query = is_array($decoded) ? ($decoded['query'] ?? null) : null;
        $search = is_array($query) ? ($query['search'] ?? null) : null;

        if (!is_array($search)) {
            return null;
        }

        foreach ($search as $entry) {
            $title = is_array($entry) ? ($entry['title'] ?? null) : null;

            if (!is_string($title) || preg_match('/^Q\d+$/', $title) !== 1) {
                continue;
            }

            $facts = $this->findFacts($title);

            if ($facts?->latitude === null || $facts->longitude === null) {
                continue;
            }

            $distanceKm = $this->distanceCalculator->distance($latitude, $longitude, $facts->latitude, $facts->longitude);

            if ($distanceKm <= self::NAME_SEARCH_RADIUS_KM) {
                return $facts->qid;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>|null
     */
    private function request(array $params): ?array
    {
        try {
            $response = $this->httpClient->request('GET', $this->endpoint, [
                'query' => $params,
                'timeout' => 10,
                'headers' => ['User-Agent' => self::USER_AGENT],
            ]);
            $statusCode = $response->getStatusCode();
            $raw = $response->getContent(throw: false);
        } catch (\Throwable $exception) {
            $this->logger->info('Wikidata request failed.', ['exception' => $exception->getMessage()]);

            return null;
        }

        if ($statusCode >= 400) {
            $this->logger->info('Wikidata API error.', ['status' => $statusCode]);

            return null;
        }

        try {
            /** @var array<string, mixed>|null $decoded */
            $decoded = json_decode((string) $raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->logger->info('Wikidata returned invalid JSON.');

            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    private function languageValue(mixed $languageMap): ?string
    {
        $entry = is_array($languageMap) ? ($languageMap['de'] ?? null) : null;
        $value = is_array($entry) ? ($entry['value'] ?? null) : null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * @param array<string, mixed> $claims
     */
    private function claimString(array $claims, string $property): ?string
    {
        $propertyClaims = is_array($claims[$property] ?? null) ? $claims[$property] : null;
        $first = is_array($propertyClaims) ? ($propertyClaims[0] ?? null) : null;

        if (!is_array($first)) {
            return null;
        }

        $mainsnak = is_array($first['mainsnak'] ?? null) ? $first['mainsnak'] : [];
        $dataValue = is_array($mainsnak['datavalue'] ?? null) ? $mainsnak['datavalue'] : [];
        $value = $dataValue['value'] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * P625 (Koordinate) eines Entities; Wikidata liefert den Wert als
     * Objekt mit latitude/longitude.
     *
     * @param array<string, mixed> $claims
     *
     * @return array{?float, ?float}
     */
    private function claimCoordinates(array $claims): array
    {
        $propertyClaims = is_array($claims['P625'] ?? null) ? $claims['P625'] : null;
        $first = is_array($propertyClaims) ? ($propertyClaims[0] ?? null) : null;

        if (!is_array($first)) {
            return [null, null];
        }

        $mainsnak = is_array($first['mainsnak'] ?? null) ? $first['mainsnak'] : [];
        $dataValue = is_array($mainsnak['datavalue'] ?? null) ? $mainsnak['datavalue'] : [];
        $value = $dataValue['value'] ?? null;

        if (!is_array($value)) {
            return [null, null];
        }

        $latitude = $value['latitude'] ?? null;
        $longitude = $value['longitude'] ?? null;

        return [
            is_int($latitude) || is_float($latitude) ? (float) $latitude : null,
            is_int($longitude) || is_float($longitude) ? (float) $longitude : null,
        ];
    }
}
