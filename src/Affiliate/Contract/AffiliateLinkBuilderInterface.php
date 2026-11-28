<?php

declare(strict_types=1);

namespace App\Affiliate\Contract;

use App\Affiliate\PartnerCredentials;
use App\Affiliate\ValueObject\GeneratedAffiliateLink;

/**
 * Builds an affiliate URL from a canonical target URL. Implementations must
 * be deterministic and idempotent: the same input always produces the same
 * output, existing query parameters and fragments must not be damaged and
 * tracking parameters must never be appended twice.
 */
interface AffiliateLinkBuilderInterface
{
    public function build(PartnerCredentials $credentials, string $targetUrl, ?string $subId): GeneratedAffiliateLink;
}
