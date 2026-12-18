<?php

declare(strict_types=1);

namespace App\Photon;

use App\Exception\GeoImportException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class PhotonHttpClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire(env: 'PHOTON_BASE_URL')]
        private readonly string $baseUrl = 'https://photon.komoot.io',
        #[Autowire(param: 'app.photon.min_request_interval_ms')]
        private readonly int $minRequestIntervalMs = 1200,
    ) {
    }

    /**
     * @param array<string, scalar|list<scalar>|null> $query
     *
     * @return array<string, mixed>
     */
    public function get(string $path, array $query): array
    {
        if ($this->minRequestIntervalMs > 0) {
            usleep($this->minRequestIntervalMs * 1000);
        }

        $url = rtrim($this->baseUrl, '/') . $path;
        $queryString = $this->queryString($query);
        if ($queryString !== '') {
            $url .= '?' . $queryString;
        }

        try {
            $response = $this->httpClient->request('GET', $url, [
                'timeout' => 10,
                'headers' => [
                    'Accept' => 'application/json',
                    'User-Agent' => 'YourTrip/1.0 (https://your-trip.eu)',
                ],
            ]);
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 400) {
                throw new GeoImportException(sprintf('Photon-API Fehler: HTTP %d.', $statusCode));
            }

            $body = $response->toArray(throw: false);
        } catch (TransportExceptionInterface|DecodingExceptionInterface $exception) {
            throw new GeoImportException('Photon-API nicht erreichbar oder mit ungültiger Antwort.', 0, $exception);
        }

        if (!is_array($body)) {
            throw new GeoImportException('Unerwartete Antwort der Photon-API.');
        }

        /** @var array<string, mixed> $body */
        return $body;
    }

    /**
     * @param array<string, scalar|list<scalar>|null> $query
     */
    private function queryString(array $query): string
    {
        $parts = [];
        foreach ($query as $key => $value) {
            $values = is_array($value) ? $value : [$value];
            foreach ($values as $item) {
                if ($item === null) {
                    continue;
                }

                $parts[] = rawurlencode((string) $key) . '=' . rawurlencode((string) $item);
            }
        }

        return implode('&', $parts);
    }
}
