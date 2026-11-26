<?php

declare(strict_types=1);

namespace App\Service\Affiliate;

use App\Entity\AffiliateOffer;
use App\Exception\UnsafeAffiliateRedirectException;

final class AffiliateRedirectResolver
{
    /**
     * Validates the stored target URL of an offer against the partner's
     * allowlist before any redirect happens (no open redirects).
     */
    public function resolveTargetUrl(AffiliateOffer $offer): string
    {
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

        return $targetUrl;
    }
}
