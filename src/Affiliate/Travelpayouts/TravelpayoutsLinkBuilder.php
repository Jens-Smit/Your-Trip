<?php

declare(strict_types=1);

namespace App\Affiliate\Travelpayouts;

use App\Affiliate\Contract\AffiliateLinkBuilderInterface;
use App\Affiliate\PartnerCredentials;
use App\Affiliate\ValueObject\GeneratedAffiliateLink;

final class TravelpayoutsLinkBuilder implements AffiliateLinkBuilderInterface
{
    private const VERSION = 'travelpayouts-links-v1/1.0';

    public function __construct(
        private readonly TravelpayoutsApiClient $apiClient,
    ) {
    }

    public function build(PartnerCredentials $credentials, string $targetUrl, ?string $subId): GeneratedAffiliateLink
    {
        return new GeneratedAffiliateLink(
            $this->apiClient->createLink($credentials, $targetUrl, $subId),
            'deeplink_api',
            self::VERSION,
        );
    }
}
