<?php

declare(strict_types=1);

namespace App\Affiliate;

use App\Affiliate\Contract\AffiliateLinkBuilderInterface;
use App\Affiliate\ValueObject\GeneratedAffiliateLink;
use App\Exception\AffiliateApiException;

/**
 * Deterministic parameter-template link builder: appends documented tracking
 * parameters (e.g. a publisher id) to the target URL itself. Parameters are
 * taken from the non-secret partner settings; existing query parameters and
 * fragments are preserved, tracking parameters are never duplicated.
 */
final class TemplateLinkBuilder implements AffiliateLinkBuilderInterface
{
    private const VERSION = 'template/1.0';

    /**
     * @param array<string, string> $templateParams
     */
    public function __construct(
        private readonly array $templateParams = [],
    ) {
    }

    public function build(PartnerCredentials $credentials, string $targetUrl, ?string $subId): GeneratedAffiliateLink
    {
        $params = $this->templateParams;

        if ($params === []) {
            foreach ($credentials->settings as $key => $value) {
                if (str_starts_with($key, 'param_') && $value !== '') {
                    $params[substr($key, strlen('param_'))] = $value;
                }
            }
        }

        if ($params === []) {
            throw new AffiliateApiException('Keine Template-Parameter fuer den Partner konfiguriert.');
        }

        $parts = parse_url($targetUrl);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            throw new AffiliateApiException('Ziel-URL ist ungueltig.');
        }

        $query = [];
        if (isset($parts['query']) && $parts['query'] !== '') {
            parse_str($parts['query'], $query);
        }

        foreach ($params as $key => $value) {
            if (!is_string($key) || $key === '' || !is_string($value)) {
                continue;
            }
            if ($subId !== null && $key === 'sub_id') {
                $value = $subId;
            }
            $query[$key] = $value;
        }

        if ($subId !== null && !array_key_exists('sub_id', $query)) {
            $query['sub_id'] = $subId;
        }

        $url = $parts['scheme'].'://'.$parts['host']
            .($parts['path'] ?? '/')
            .($query !== [] ? '?'.http_build_query($query) : '')
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');

        return new GeneratedAffiliateLink($url, 'template', self::VERSION);
    }
}
