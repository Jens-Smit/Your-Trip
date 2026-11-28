<?php

declare(strict_types=1);

namespace App\Affiliate\Contract;

use App\Entity\AffiliateOffer;
use App\Entity\AffiliatePartner;

/**
 * Audit trail port for affiliate status and configuration changes. Details
 * must never contain credentials or secrets.
 */
interface AffiliateAuditLoggerInterface
{
    public function logStatusChange(AffiliatePartner $partner, string $from, string $to, ?string $reason, ?string $actorEmail): void;

    /**
     * @param array<string, mixed>|null $detail
     */
    public function logPartnerAction(AffiliatePartner $partner, string $action, ?array $detail = null, ?string $actorEmail = null): void;

    /**
     * @param array<string, mixed>|null $detail
     */
    public function logOfferAction(?AffiliatePartner $partner, AffiliateOffer $offer, string $action, ?array $detail = null, ?string $actorEmail = null): void;
}
