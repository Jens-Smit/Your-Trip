<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Affiliate\AffiliateLinkGenerator;
use App\Affiliate\AffiliateUrlGuard;
use App\Affiliate\Catalog\PartnerCatalog;
use App\Affiliate\Contract\AffiliateConnectionTesterInterface;
use App\Affiliate\Contract\AffiliateLinkBuilderInterface;
use App\Affiliate\Contract\AffiliateNetworkAdapterInterface;
use App\Affiliate\PartnerCredentials;
use App\Affiliate\Security\CredentialVault;
use App\Affiliate\Security\SecretCipher;
use App\Affiliate\Travelpayouts\TravelpayoutsConnectionTester;
use App\Affiliate\Travelpayouts\TravelpayoutsLinkBuilder;
use App\Affiliate\ValueObject\ConnectionTestResult;
use App\Affiliate\ValueObject\GeneratedAffiliateLink;
use App\Entity\AffiliateOffer;
use App\Entity\AffiliatePartner;
use App\Exception\UnsupportedLinkModeException;
use App\Exception\UnsafeAffiliateRedirectException;
use App\Tests\Support\AuditLogSpy;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class AffiliateLinkGeneratorTest extends TestCase
{
    private const KEY = 'dGVzdC1vbmx5LWFmZmlsaWF0ZS1lbmNyeXB0aW9uMDA=';

    public function testGeneratesAndStoresAffiliateLinkForOffer(): void
    {
        $partner = $this->configuredTravelpayoutsPartner();

        $offer = new AffiliateOffer($partner, 'Hotel', 'accommodation', 'https://brand.example/hotel/123');

        $link = $this->generator()->generateForOffer($offer, 'yourtrip_offer_1');

        self::assertSame('https://brand.tp.example/c/abc', $offer->getAffiliateUrl());
        self::assertSame('deeplink_api', $offer->getLinkType());
        self::assertSame('yourtrip_offer_1', $offer->getSubId());
        self::assertNotNull($offer->getLinkVerifiedAt());
        self::assertSame('deeplink_api', $link->linkType);
        self::assertTrue($partner->allowsVerifiedHost('brand.tp.example'));
    }

    public function testRejectsTargetUrlOutsideAllowlist(): void
    {
        $partner = new AffiliatePartner('Travelpayouts', ['brand.example']);
        $partner->setLinkMode(AffiliatePartner::LINK_MODE_DEEPLINK_API);

        $offer = new AffiliateOffer($partner, 'Hotel', 'accommodation', 'https://other.example/hotel/123');

        $this->expectException(UnsafeAffiliateRedirectException::class);

        $this->generator()->generateForOffer($offer, null);
    }

    public function testManualModeThrowsInsteadOfInventingLinks(): void
    {
        $partner = new AffiliatePartner('Manuell', ['partner.example']);
        $offer = new AffiliateOffer($partner, 'Hotel', 'accommodation', 'https://partner.example/hotel/123');

        $this->expectException(UnsupportedLinkModeException::class);

        $this->generator()->generateForOffer($offer, null);
    }

    public function testTestLinkIsStoredOnPartner(): void
    {
        $partner = $this->configuredTravelpayoutsPartner();

        $url = $this->generator()->generateTestLink($partner, 'https://brand.example/');

        self::assertSame('https://brand.tp.example/c/abc', $url);
        self::assertSame($url, $partner->getTestAffiliateUrl());
        self::assertNotNull($partner->getTestGeneratedAt());
        self::assertNull($partner->getTestConfirmedAt());
    }

    public function testGeneratedAffiliateUrlMustBeHttps(): void
    {
        $partner = $this->configuredTravelpayoutsPartner();

        $offer = new AffiliateOffer($partner, 'Hotel', 'accommodation', 'https://brand.example/hotel/123');

        $this->expectException(UnsafeAffiliateRedirectException::class);

        $this->generator(new MockHttpClient(new MockResponse(json_encode([
            'result' => ['links' => [['code' => 'success', 'partner_url' => 'http://brand.tp.example/c/abc']]],
        ]) ?: '{}')))->generateForOffer($offer, null);
    }

    private function configuredTravelpayoutsPartner(): AffiliatePartner
    {
        $partner = new AffiliatePartner('Travelpayouts', ['brand.example']);
        $partner->setCatalogKey('travelpayouts');
        $partner->setNetwork('travelpayouts');
        $partner->setLinkMode(AffiliatePartner::LINK_MODE_DEEPLINK_API);
        $partner->setSettings(['marker' => '339296', 'trs' => '197987']);
        $cipher = new SecretCipher(self::KEY);
        $partner->setSecrets($cipher->encrypt((string) json_encode(['api_token' => 'tp_token_123'])));
        $partner->setCredentialsConfigured(true);

        return $partner;
    }

    private function generator(?MockHttpClient $client = null): AffiliateLinkGenerator
    {
        $client ??= new MockHttpClient(new MockResponse(json_encode([
            'result' => ['links' => [['code' => 'success', 'partner_url' => 'https://brand.tp.example/c/abc']]],
        ]) ?: '{}', ['http_code' => 200]));

        $catalog = new PartnerCatalog([
            'travelpayouts' => [
                'label' => 'Travelpayouts',
                'network' => 'travelpayouts',
                'credentials' => [
                    'marker' => ['label' => 'Marker', 'secret' => false, 'required' => true],
                    'trs' => ['label' => 'trs', 'secret' => false, 'required' => true],
                    'api_token' => ['label' => 'API-Token', 'secret' => true, 'required' => true],
                    'test_url' => ['label' => 'Test-URL', 'secret' => false, 'required' => false],
                ],
            ],
        ]);

        $apiClient = new \App\Affiliate\Travelpayouts\TravelpayoutsApiClient($client);
        $builder = new TravelpayoutsLinkBuilder($apiClient);
        $tester = new TravelpayoutsConnectionTester($apiClient);
        $adapter = new class implements AffiliateNetworkAdapterInterface {
            public function __construct(
                private ?AffiliateLinkBuilderInterface $builder = null,
                private ?AffiliateConnectionTesterInterface $tester = null,
            ) {
            }

            public static function make(AffiliateLinkBuilderInterface $builder, AffiliateConnectionTesterInterface $tester): self
            {
                return new self($builder, $tester);
            }

            public function key(): string
            {
                return 'travelpayouts';
            }

            public function label(): string
            {
                return 'Travelpayouts';
            }

            public function linkBuilder(): ?AffiliateLinkBuilderInterface
            {
                return $this->builder;
            }

            public function connectionTester(): ?AffiliateConnectionTesterInterface
            {
                return $this->tester;
            }
        };

        $vault = new CredentialVault(new SecretCipher(self::KEY), $catalog);

        return new AffiliateLinkGenerator(
            $vault,
            new AffiliateUrlGuard(),
            [$adapter::make($builder, $tester)],
        );
    }
}
