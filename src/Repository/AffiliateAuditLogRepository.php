<?php

declare(strict_types=1);

namespace App\Repository;

use App\Affiliate\Contract\AffiliateAuditLoggerInterface;
use App\Entity\AffiliateAuditLog;
use App\Entity\AffiliateOffer;
use App\Entity\AffiliatePartner;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AffiliateAuditLog>
 */
final class AffiliateAuditLogRepository extends ServiceEntityRepository implements AffiliateAuditLoggerInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AffiliateAuditLog::class);
    }

    public function save(AffiliateAuditLog $log): void
    {
        $this->getEntityManager()->persist($log);
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<AffiliateAuditLog>
     */
    public function findRecent(int $limit = 100): array
    {
        /** @var list<AffiliateAuditLog> $logs */
        $logs = $this->findBy([], ['createdAt' => 'DESC', 'id' => 'DESC'], $limit);

        return $logs;
    }

    /**
     * @return list<AffiliateAuditLog>
     */
    public function findForPartner(AffiliatePartner $partner, int $limit = 50): array
    {
        /** @var list<AffiliateAuditLog> $logs */
        $logs = $this->findBy(['partner' => $partner], ['createdAt' => 'DESC', 'id' => 'DESC'], $limit);

        return $logs;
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
