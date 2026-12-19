<?php

declare(strict_types=1);

namespace App\Routing;

use App\Routing\Contract\RoutingGatewayInterface;
use App\Routing\Dto\RouteResult;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * RI-5: adapter for the OpenRouteService directions API
 * (https://api.openrouteservice.org/v2/directions/{profile}, operated by
 * HeiGIT/GIScience, University of Heidelberg, Germany). Only coordinate
 * pairs are transmitted; no IP is stored by YourTrip. Without an API key
 * (ORS_API_KEY) the gateway returns null and the caller keeps the
 * air-line fallback - no request, no abort, no fake routing.
 *
 * Caching: successful routes are cached for 24 h per route/profile; failed
 * lookups are negatively cached for 24 h to prevent request storms
 * (pattern of the Wikimedia adapter).
 */
final class OpenRouteServiceGateway implements RoutingGatewayInterface
{
    private const int TIMEOUT_SECONDS = 5;
    private const int CACHE_TTL_SECONDS = 86400;
    private const string CACHE_KEY_PREFIX = 'app.routing.ors.';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        private readonly CacheItemPoolInterface $cache,
        #[\Symfony\Component\DependencyInjection\Attribute\Autowire(env: 'ORS_API_KEY')]
        private readonly string $apiKey = '',
        #[\Symfony\Component\DependencyInjection\Attribute\Autowire(env: 'ORS_ENDPOINT')]
        private readonly string $endpoint = 'https://api.openrouteservice.org',
    ) {
    }

    public function findRoute(string $profile, float $fromLatitude, float $fromLongitude, float $toLatitude, float $toLongitude): ?RouteResult
    {
        $orsProfile = RoutingProfile::orsProfile($profile);

        if ($orsProfile === null) {
            $this->logger->info('ORS routing requested with unknown profile.', ['profile' => $profile]);

            return null;
        }

        if ($this->apiKey === '') {
            $this->logger->info('ORS routing skipped: no ORS_API_KEY configured (air-line fallback stays in place).');

            return null;
        }

        $cacheKey = self::CACHE_KEY_PREFIX.hash('sha256', $orsProfile.'|'.$this->round($fromLatitude).','.$this->round($fromLongitude).'|'.$this->round($toLatitude).','.$this->round($toLongitude));
        $cacheItem = $this->cache->getItem($cacheKey);

        $cached = $cacheItem->get();
        if ($cached instanceof RouteResult) {
            return $cached;
        }

        if ($cached === false) {
            return null;
        }

        try {
            $response = $this->httpClient->request('GET', $this->endpoint.'/v2/directions/'.$orsProfile, [
                'query' => [
                    'start' => $this->round($fromLongitude).','.$this->round($fromLatitude),
                    'end' => $this->round($toLongitude).','.$this->round($toLatitude),
                ],
                'timeout' => self::TIMEOUT_SECONDS,
                'headers' => [
                    'Authorization' => $this->apiKey,
                    'User-Agent' => 'YourTrip/1.0 (contact: info@yourtrip.eu)',
                ],
            ]);
            $statusCode = $response->getStatusCode();
            $raw = $response->getContent(throw: false);
        } catch (\Throwable $exception) {
            $this->logger->info('OpenRouteService request failed.', ['exception' => $exception->getMessage()]);
            $this->cacheNegative($cacheItem);

            return null;
        }

        if ($statusCode !== 200) {
            $this->logger->info('OpenRouteService returned an error status.', ['status' => $statusCode]);
            $this->cacheNegative($cacheItem);

            return null;
        }

        $result = $this->parseResponse($raw);

        if ($result === null) {
            $this->cacheNegative($cacheItem);

            return null;
        }

        $cacheItem->set($result);
        $cacheItem->expiresAfter(self::CACHE_TTL_SECONDS);
        $this->cache->save($cacheItem);

        return $result;
    }

    private function parseResponse(string $raw): ?RouteResult
    {
        if ($raw === '') {
            return null;
        }

        try {
            /** @var array<string, mixed>|null $decoded */
            $decoded = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->logger->info('OpenRouteService returned invalid JSON.');

            return null;
        }

        $features = is_array($decoded) ? ($decoded['features'] ?? null) : null;
        $feature = is_array($features) && isset($features[0]) && is_array($features[0]) ? $features[0] : null;

        if ($feature === null) {
            return null;
        }

        $properties = is_array($feature['properties'] ?? null) ? $feature['properties'] : null;
        $summary = is_array($properties['summary'] ?? null) ? $properties['summary'] : null;
        $distanceMeters = $summary['distance'] ?? null;
        $durationSeconds = $summary['duration'] ?? null;

        $geometry = is_array($feature['geometry'] ?? null) ? $feature['geometry'] : null;
        $coordinates = is_array($geometry['coordinates'] ?? null) ? $geometry['coordinates'] : null;

        if (!is_numeric($distanceMeters) || !is_numeric($durationSeconds) || !is_array($coordinates) || $coordinates === []) {
            return null;
        }

        $polyline = [];
        foreach ($coordinates as $coordinate) {
            if (!is_array($coordinate) || count($coordinate) < 2 || !is_numeric($coordinate[0]) || !is_numeric($coordinate[1])) {
                continue;
            }

            $polyline[] = [(float) $coordinate[1], (float) $coordinate[0]];
        }

        if ($polyline === []) {
            return null;
        }

        return new RouteResult('ors', (int) round((float) $distanceMeters), (int) round((float) $durationSeconds), $polyline);
    }

    private function cacheNegative(\Psr\Cache\CacheItemInterface $cacheItem): void
    {
        $cacheItem->set(false);
        $cacheItem->expiresAfter(self::CACHE_TTL_SECONDS);
        $this->cache->save($cacheItem);
    }

    private function round(float $value): float
    {
        return round($value, 5);
    }
}
