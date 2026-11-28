<?php

declare(strict_types=1);

namespace App\Service\Affiliate;

use App\Affiliate\AffiliateUrlGuard;
use App\Entity\AffiliateOffer;
use App\Exception\UnsafeAffiliateRedirectException;

final class AffiliateRedirectResolver
{
    public function __construct(
        private readonly AffiliateUrlGuard $urlGuard,
    ) {
    }

    /**
     * Resolves the redirect target of an offer. Prefers the generated and
     * verified affiliate URL; falls back to the canonical target URL if no
     * affiliate link exists (legacy/manual offers). Both variants are
     * validated against HTTPS and the partner host allowlist before any
     * redirect happens (no open redirects).
     */
    public function resolveTargetUrl(AffiliateOffer $offer): string
    {
        $affiliateUrl = $offer->getAffiliateUrl();

        if ($affiliateUrl !== null && $affiliateUrl !== '') {
            return $this->urlGuard->assertValidAffiliateUrl($offer->getPartner(), $affiliateUrl);
        }

        $targetUrl = $offer->getTargetUrl();

        $scheme = parse_url($targetUrl, PHP_URL_SCHEME);
        if ($scheme !== 'https') {
            throw new UnsafeAffiliateRedirectException('Affiliate target URL must use HTTPS.');
        }

        $host = parse_url($targetUrl, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            throw new UnsafeAffiliateRedirectException('Affiliate target URL has no valid host.');
        }

        if (!$offer->getPartner()->allowsHost($host)) {
            throw new UnsafeAffiliateRedirectException(
                sprintf('Host "%s" is not allowed for partner "%s".', $host, $offer->getPartner()->getName()),
            );
        }

        return $this->urlGuard->assertValidTargetUrl($offer->getPartner(), $targetUrl);
    }
}
