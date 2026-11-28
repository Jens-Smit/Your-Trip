<?php

declare(strict_types=1);

namespace App\Affiliate\Contract;

use App\Affiliate\PartnerCredentials;

/**
 * Imports confirmed conversions/commissions from an official partner report
 * API or postback access, if and only if the partner's terms allow it.
 * Clicks are never conversions: commissions must never be estimated.
 */
interface AffiliateConversionImporterInterface
{
    /**
     * @return iterable<array<string, mixed>>
     */
    public function fetchConversions(PartnerCredentials $credentials, ?\DateTimeImmutable $since = null): iterable;
}
