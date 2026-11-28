<?php

declare(strict_types=1);

namespace App\Affiliate;

use App\Affiliate\Contract\AffiliateLinkBuilderInterface;
use App\Affiliate\Contract\AffiliateNetworkAdapterInterface;
use App\Affiliate\Security\CredentialVault;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use App\Affiliate\ValueObject\GeneratedAffiliateLink;
use App\Entity\AffiliateOffer;
use App\Entity\AffiliatePartner;
use App\Exception\AffiliateApiException;
use App\Exception\UnsupportedLinkModeException;

/**
 * Generates, validates and stores affiliate links. Deterministic and
 * idempotent: identical inputs produce identical stored results.
 */
final class AffiliateLinkGenerator
{
    /**
     * @param iterable<AffiliateNetworkAdapterInterface> $adapters tagged with app.affiliate.adapter
     */
    public function __construct(
        private readonly CredentialVault $credentialVault,
        private readonly AffiliateUrlGuard $urlGuard,
        private readonly iterable $adapters = [],
    ) {
    }

    public function generateForOffer(AffiliateOffer $offer, ?string $subId = null): GeneratedAffiliateLink
    {
        $partner = $offer->getPartner();
        $this->urlGuard->assertValidTargetUrl($partner, $offer->getTargetUrl());

        $link = $this->build($partner, $offer->getTargetUrl(), $subId ?? $offer->getSubId());

        $affiliateUrl = $this->urlGuard->assertSafeAffiliateUrl($link->affiliateUrl);

        $offer->setAffiliateUrl($affiliateUrl);
        $offer->setLinkType($link->linkType);
        $offer->setBuilderVersion($link->builderVersion);
        $offer->setSubId($subId ?? $offer->getSubId());
        $offer->setLinkVerifiedAt(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));

        $host = parse_url($affiliateUrl, PHP_URL_HOST);
        if (is_string($host) && $host !== '') {
            $partner->addVerifiedHost($host);
        }

        return $link;
    }

    /**
     * Test link for the onboarding wizard: generated like a regular link but
     * stored on the partner, never on a public offer.
     */
    public function generateTestLink(AffiliatePartner $partner, string $targetUrl): string
    {
        $this->urlGuard->assertValidTargetUrl($partner, $targetUrl);

        $link = $this->build($partner, $targetUrl, 'yourtrip_test');

        $affiliateUrl = $this->urlGuard->assertSafeAffiliateUrl($link->affiliateUrl);

        $host = parse_url($affiliateUrl, PHP_URL_HOST);
        if (is_string($host) && $host !== '') {
            $partner->addVerifiedHost($host);
        }

        $partner->setTestAffiliateUrl($affiliateUrl);
        $partner->setTestGeneratedAt(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        $partner->setTestConfirmedAt(null);

        return $affiliateUrl;
    }

    private function build(AffiliatePartner $partner, string $targetUrl, ?string $subId): GeneratedAffiliateLink
    {
        $credentials = $this->credentialVault->load($partner);

        return match ($partner->getLinkMode()) {
            AffiliatePartner::LINK_MODE_DEEPLINK_API => $this->builderFor($partner)->build($credentials, $targetUrl, $subId),
            AffiliatePartner::LINK_MODE_TEMPLATE => (new TemplateLinkBuilder())->build($credentials, $targetUrl, $subId),
            AffiliatePartner::LINK_MODE_MANUAL => throw new UnsupportedLinkModeException(
                'Fuer den manuellen Modus wird der Affiliate-Link vom Betreiber hinterlegt und nicht automatisch generiert.',
            ),
            default => throw new UnsupportedLinkModeException(sprintf('Link-Modus "%s" wird nicht unterstuetzt.', $partner->getLinkMode())),
        };
    }

    private function builderFor(AffiliatePartner $partner): AffiliateLinkBuilderInterface
    {
        foreach ($this->adapters as $adapter) {
            if ($adapter->key() === $partner->getNetwork()) {
                $builder = $adapter->linkBuilder();

                if ($builder === null) {
                    throw new AffiliateApiException(sprintf('Der Adapter "%s" unterstuetzt keine automatische Linkgenerierung.', $adapter->key()));
                }

                return $builder;
            }
        }

        throw new AffiliateApiException(sprintf('Kein Adapter fuer Netzwerk "%s" vorhanden.', $partner->getNetwork()));
    }
}
