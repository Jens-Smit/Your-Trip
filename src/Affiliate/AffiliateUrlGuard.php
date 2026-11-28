<?php

declare(strict_types=1);

namespace App\Affiliate;

use App\Entity\AffiliatePartner;
use App\Exception\UnsafeAffiliateRedirectException;

/**
 * Validates target and affiliate URLs before storage or redirect:
 * HTTPS only, host normalization (IDN to ASCII where available),
 * rejection of control characters (CRLF injection) and host allowlist.
 */
final class AffiliateUrlGuard
{
    public function assertValidTargetUrl(AffiliatePartner $partner, string $url): string
    {
        $url = $this->assertSafeUrl($url);

        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            throw new UnsafeAffiliateRedirectException('URL enthaelt keinen gueltigen Host.');
        }

        $normalized = AffiliatePartner::normalizeHost($host);
        if ($normalized === '') {
            throw new UnsafeAffiliateRedirectException('Host konnte nicht normalisiert werden.');
        }

        if (!$partner->allowsHost($host)) {
            throw new UnsafeAffiliateRedirectException(
                sprintf('Host "%s" ist fuer diesen Partner nicht freigegeben.', $normalized),
            );
        }

        return $url;
    }

    /**
     * Structural check of a freshly generated affiliate URL (HTTPS, host,
     * no control characters). Does not check the allowlist because network
     * redirect hosts are only known after the first generation; the redirect
     * resolver enforces allowlist and verified hosts on every click.
     */
    public function assertSafeAffiliateUrl(string $url): string
    {
        return $this->assertSafeUrl($url);
    }

    /**
     * Affiliate URLs may point at network redirect hosts recorded as
     * verified during link generation.
     */
    public function assertValidAffiliateUrl(AffiliatePartner $partner, string $url): string
    {
        $url = $this->assertSafeUrl($url);

        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            throw new UnsafeAffiliateRedirectException('Affiliate-URL enthaelt keinen gueltigen Host.');
        }

        $normalized = AffiliatePartner::normalizeHost($host);
        if ($normalized === '') {
            throw new UnsafeAffiliateRedirectException('Host konnte nicht normalisiert werden.');
        }

        if (!$partner->allowsHost($host) && !$partner->allowsVerifiedHost($host)) {
            throw new UnsafeAffiliateRedirectException(
                sprintf('Affiliate-Host "%s" ist nicht freigegeben.', $normalized),
            );
        }

        return $url;
    }

    /**
     * @return non-empty-string
     */
    private function assertSafeUrl(string $url): string
    {
        $url = trim($url);

        if ($url === '' || preg_match('/[\x00-\x1f\x7f]/', $url) === 1) {
            throw new UnsafeAffiliateRedirectException('URL ist ungueltig.');
        }

        if (parse_url($url, PHP_URL_SCHEME) !== 'https') {
            throw new UnsafeAffiliateRedirectException('URL muss HTTPS verwenden.');
        }

        if (parse_url($url, PHP_URL_HOST) === false) {
            throw new UnsafeAffiliateRedirectException('URL ist ungueltig.');
        }

        return $url;
    }
}
