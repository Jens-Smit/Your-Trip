<?php

declare(strict_types=1);

namespace App\Wiki;

use App\Wiki\Contract\WikipediaGatewayInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Adapter for the German Wikipedia TextExtracts API (Stufe 3). Extracts are
 * licensed CC BY-SA 4.0; callers must store the provenance per entity and
 * surface the attribution on the page.
 */
final class WikipediaGateway implements WikipediaGatewayInterface
{
    private const string USER_AGENT = 'YourTrip/1.0 (contact: info@yourtrip.eu)';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        #[Autowire(env: 'WIKIPEDIA_API_ENDPOINT')]
        private readonly string $endpoint = 'https://de.wikipedia.org/w/api.php',
        #[Autowire(service: 'cache.app')]
        private readonly ?CacheInterface $cache = null,
    ) {
    }

    public function findExtract(string $articleTitle): ?string
    {
        $title = trim($articleTitle);

        if ($title === '') {
            return null;
        }

        // Phase 3: identische Lookups cachen (24 h positive, 1 h negative
        // Ergebnisse), damit wiederholte Anreicherungslaeufe die oeffentliche
        // API nicht mit denselben Abfragen belasten.
        if ($this->cache === null) {
            return $this->fetchExtract($title);
        }

        $key = 'wikipedia.extract.'.hash('sha256', mb_strtolower($title));
        $cached = $this->cache->get($key, function (ItemInterface $item) use ($title): string {
            $extract = $this->fetchExtract($title);
            $item->expiresAfter($extract !== null ? 86400 : 3600);

            return $extract ?? '';
        });

        return $cached === '' ? null : $cached;
    }

    private function fetchExtract(string $articleTitle): ?string
    {
        try {
            $response = $this->httpClient->request('GET', $this->endpoint, [
                'query' => [
                    'action' => 'query',
                    'format' => 'json',
                    'prop' => 'extracts',
                    'exintro' => 1,
                    'explaintext' => 1,
                    'redirects' => 1,
                    'titles' => $articleTitle,
                ],
                'timeout' => 10,
                'headers' => ['User-Agent' => self::USER_AGENT],
            ]);
            $statusCode = $response->getStatusCode();
            $raw = $response->getContent(throw: false);
        } catch (\Throwable $exception) {
            $this->logger->info('Wikipedia request failed.', ['exception' => $exception->getMessage()]);

            return null;
        }

        if ($statusCode >= 400) {
            $this->logger->info('Wikipedia API error.', ['status' => $statusCode]);

            return null;
        }

        try {
            /** @var array<string, mixed>|null $decoded */
            $decoded = json_decode((string) $raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->logger->info('Wikipedia returned invalid JSON.');

            return null;
        }

        $query = is_array($decoded) ? ($decoded['query'] ?? null) : null;
        $pages = is_array($query) ? ($query['pages'] ?? null) : null;

        if (!is_array($pages) || $pages === []) {
            return null;
        }

        foreach ($pages as $page) {
            $extract = is_array($page) ? ($page['extract'] ?? null) : null;

            if (is_string($extract) && trim($extract) !== '') {
                return trim($extract);
            }
        }

        return null;
    }
}
