<?php

declare(strict_types=1);

namespace App\Affiliate\Travelpayouts;

use App\Affiliate\PartnerCredentials;
use App\Exception\AffiliateApiException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Client for the official Travelpayouts partner links API.
 *
 * Verified against the official documentation:
 * POST https://api.travelpayouts.com/links/v1/create
 * - header X-Access-Token carries the API token
 * - body: {"trs": <project id>, "marker": <partner id>, "shorten": bool,
 *          "links": [{"url": <target url>, "sub_id": <optional>}]}
 * - response: {"result": {"links": [{"code": "success", "partner_url": ...}]}}
 * Limits: max. 100 requests per minute per marker, max. 10 links per request.
 */
final class TravelpayoutsApiClient
{
    private const ENDPOINT = 'https://api.travelpayouts.com/links/v1/create';

    public function __construct(
        #[Autowire(service: 'app.affiliate.http_client')]
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    /**
     * @throws AffiliateApiException on transport or API errors
     */
    public function createLink(PartnerCredentials $credentials, string $targetUrl, ?string $subId): string
    {
        $token = $credentials->secret('api_token');
        $marker = $credentials->setting('marker');
        $trs = $credentials->setting('trs');

        if ($token === null || $marker === null || $trs === null) {
            throw new AffiliateApiException('Travelpayouts-Konfiguration ist unvollstaendig (marker, trs oder api_token fehlen).');
        }

        $payload = [
            'trs' => $trs,
            'marker' => $marker,
            'shorten' => false,
            'links' => [
                ['url' => $targetUrl] + ($subId !== null ? ['sub_id' => $subId] : []),
            ],
        ];

        $attempt = function () use ($token, $payload): array {
            $response = $this->httpClient->request('POST', self::ENDPOINT, [
                'headers' => ['X-Access-Token' => $token, 'Content-Type' => 'application/json'],
                'json' => $payload,
            ]);
            $statusCode = $response->getStatusCode();
            $body = $response->toArray(throw: false);

            return [$statusCode, $body];
        };

        try {
            [$statusCode, $body] = $attempt();
            // One retry on transport-level failure or server error, then fail.
            if ($statusCode >= 500) {
                [$statusCode, $body] = $attempt();
            }
        } catch (\Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface $e) {
            throw new AffiliateApiException('Travelpayouts-API nicht erreichbar.', 0, $e);
        }

        if ($statusCode === 401) {
            throw new AffiliateApiException('Travelpayouts-API-Token ist ungueltig (401).');
        }

        if ($statusCode >= 400) {
            throw new AffiliateApiException(\sprintf('Travelpayouts-API-Fehler (HTTP %d).', $statusCode));
        }

        $link = $body['result']['links'][0] ?? null;
        if (!is_array($link)) {
            throw new AffiliateApiException('Unerwartete Antwort der Travelpayouts-API.');
        }

        $code = $link['code'] ?? null;
        $partnerUrl = $link['partner_url'] ?? null;

        if ($code === 'success' && is_string($partnerUrl) && $partnerUrl !== '') {
            return $partnerUrl;
        }

        $message = is_string($link['message'] ?? null) ? $link['message'] : 'Link konnte nicht erstellt werden.';
        throw new AffiliateApiException('Travelpayouts: '.mb_substr($message, 0, 200));
    }
}
