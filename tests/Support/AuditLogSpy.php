<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Affiliate\Contract\AffiliateAuditLoggerInterface;
use App\Entity\AffiliateAuditLog;
use App\Entity\AffiliateOffer;
use App\Entity\AffiliatePartner;

/**
 * In-memory stand-in for the audit log repository in unit tests.
 */
final class AuditLogSpy implements AffiliateAuditLoggerInterface
{
    /** @var list<AffiliateAuditLog> */
    public array $entries = [];

    private function __construct()
    {
        // no parent call: no Doctrine registry needed
    }

    public static function create(): self
    {
        return new self();
    }

    public function save(AffiliateAuditLog $log): void
    {
        $this->entries[] = $log;
    }

    /**
     * @return list<AffiliateAuditLog>
     */
    public function findRecent(int $limit = 100): array
    {
        return \array_slice($this->entries, -$limit);
    }

    /**
     * @return list<AffiliateAuditLog>
     */
    public function findForPartner(AffiliatePartner $partner, int $limit = 50): array
    {
        return \array_values(\array_filter(
            $this->entries,
            static fn (AffiliateAuditLog $log): bool => $log->getPartner() === $partner,
        ));
    }

    public function logStatusChange(AffiliatePartner $partner, string $from, string $to, ?string $reason, ?string $actorEmail): void
    {
        $this->save(new AffiliateAuditLog(
            'partner_status_change',
            $partner,
            null,
            ['from' => $from, 'to' => $to, 'reason' => $reason],
            $actorEmail,
        ));
    }

    public function logPartnerAction(AffiliatePartner $partner, string $action, ?array $detail = null, ?string $actorEmail = null): void
    {
        $this->save(new AffiliateAuditLog($action, $partner, null, $detail, $actorEmail));
    }

    public function logOfferAction(?AffiliatePartner $partner, AffiliateOffer $offer, string $action, ?array $detail = null, ?string $actorEmail = null): void
    {
        $this->save(new AffiliateAuditLog($action, $partner, $offer, $detail, $actorEmail));
    }
}
