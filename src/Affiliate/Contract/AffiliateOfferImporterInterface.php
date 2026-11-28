<?php

declare(strict_types=1);

namespace App\Affiliate\Contract;

use App\Affiliate\PartnerCredentials;

/**
 * Imports offers from an official, permitted partner feed or API. Importers
 * must be idempotent (deduplicated by external identifier) and must never
 * invent prices, availability or links.
 */
interface AffiliateOfferImporterInterface
{
    /**
     * @return iterable<array<string, mixed>>
     */
    public function fetchOffers(PartnerCredentials $credentials, ?\DateTimeImmutable $since = null): iterable;
}
