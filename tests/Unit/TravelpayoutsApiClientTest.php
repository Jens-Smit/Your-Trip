<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Affiliate\PartnerCredentials;
use App\Affiliate\Travelpayouts\TravelpayoutsApiClient;
use App\Exception\AffiliateApiException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class TravelpayoutsApiClientTest extends TestCase
{
    private const TOKEN = 'tp_token_123';
    private const MARKER = '339296';
    private const TRS = '197987';

    public function testCreatesLinkFromSuccessfulApiResponse(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url, array $options): MockResponse {
            self::assertSame('POST', $method);
            self::assertSame('https://api.travelpayouts.com/links/v1/create', $url);
            self::assertStringContainsString(self::TOKEN, $options['normalized_headers']['x-access-token'][0] ?? '');
            $body = (string) $options['body'];
            $decoded = json_decode($body, true);
            self::assertIsArray($decoded);
            self::assertSame(self::TRS, $decoded['trs'] ?? null);
            self::assertSame(self::MARKER, $decoded['marker'] ?? null);
            self::assertFalse((bool) ($decoded['shorten'] ?? null));
            $links = $decoded['links'] ?? null;
            self::assertIsArray($links);
            $firstLink = $links[0] ?? null;
            self::assertIsArray($firstLink);
            self::assertSame('https://brand.example/hotel/123', $firstLink['url'] ?? null);
            self::assertSame('yourtrip_test', $firstLink['sub_id'] ?? null);

            return new MockResponse(json_encode([
                'result' => ['links' => [
                    ['code' => 'success', 'partner_url' => 'https://brand.tp.example/c/abc?erid=1'],
                ]],
            ], JSON_THROW_ON_ERROR), ['http_code' => 200]);
        });

        $apiClient = new TravelpayoutsApiClient($client);

        $url = $apiClient->createLink(
            new PartnerCredentials(['marker' => self::MARKER, 'trs' => self::TRS], ['api_token' => self::TOKEN]),
            'https://brand.example/hotel/123',
            'yourtrip_test',
        );

        self::assertSame('https://brand.tp.example/c/abc?erid=1', $url);
    }

    public function testRejectsInvalidToken(): void
    {
        $client = new MockHttpClient(new MockResponse('{"code":"unauthorized"}', ['http_code' => 401]));
        $apiClient = new TravelpayoutsApiClient($client);

        $this->expectException(AffiliateApiException::class);
        $this->expectExceptionMessage('401');

        $apiClient->createLink($this->credentials(), 'https://brand.example/', null);
    }

    public function testSurfacesLinkLevelFailure(): void
    {
        $client = new MockHttpClient(new MockResponse(json_encode([
            'result' => ['links' => [
                ['code' => 'failed', 'message' => "can't create partner link", 'partner_url' => ''],
            ]],
        ]) ?: '{}', ['http_code' => 200]));
        $apiClient = new TravelpayoutsApiClient($client);

        $this->expectException(AffiliateApiException::class);
        $this->expectExceptionMessage("can't create partner link");

        $apiClient->createLink($this->credentials(), 'https://brand.example/', null);
    }

    public function testRejectsIncompleteConfiguration(): void
    {
        $apiClient = new TravelpayoutsApiClient(new MockHttpClient());

        $this->expectException(AffiliateApiException::class);

        $apiClient->createLink(new PartnerCredentials(), 'https://brand.example/', null);
    }

    private function credentials(): PartnerCredentials
    {
        return new PartnerCredentials(['marker' => self::MARKER, 'trs' => self::TRS], ['api_token' => self::TOKEN]);
    }
}
