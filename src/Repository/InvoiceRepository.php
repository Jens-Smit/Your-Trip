<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Invoice;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Invoice>
 */
final class InvoiceRepository extends ServiceEntityRepository
{
    private const string NUMBER_PREFIX = 'YT';

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Invoice::class);
    }

    public function save(Invoice $invoice): void
    {
        $this->getEntityManager()->persist($invoice);
        $this->getEntityManager()->flush();
    }

    public function findByPaymentId(string $paymentId): ?Invoice
    {
        /** @var Invoice|null $invoice */
        $invoice = $this->findOneBy(['paymentId' => $paymentId]);

        return $invoice;
    }

    /** @return list<Invoice> */
    public function findBySubscription(int $subscriptionId): array
    {
        /** @var list<Invoice> $result */
        $result = $this->findBy(['subscription' => $subscriptionId], ['issuedAt' => 'ASC']);

        return $result;
    }

    /**
     * Fortlaufende Belegnummer je Kalenderjahr (z. B. YT-2026-0001),
     * Muster wie in GastroOS: fortlaufende eigene Sequenz.
     */
    public function nextNumber(\DateTimeImmutable $issuedAt): string
    {
        $year = (int) $issuedAt->format('Y');

        $next = $this->createQueryBuilder('i')
            ->select('COUNT(i.id) + 1')
            ->where('i.number LIKE :prefix')
            ->setParameter('prefix', sprintf('%s-%d-%%', self::NUMBER_PREFIX, $year))
            ->getQuery()
            ->getSingleScalarResult();

        $sequence = is_int($next) || is_string($next) ? (int) $next : 1;

        return sprintf('%s-%d-%04d', self::NUMBER_PREFIX, $year, $sequence);
    }

    public function adminCountAll(): int
    {
        return (int) $this->createQueryBuilder('i')
            ->select('COUNT(i.id)')
            ->getQuery()->getSingleScalarResult();
    }

    public function adminSumCents(\DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('i')
            ->select('COALESCE(SUM(i.amountCents), 0)')
            ->andWhere('i.issuedAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()->getSingleScalarResult();
    }

    /** @return list<Invoice> */
    public function adminLatest(int $limit, int $offset): array
    {
        /** @var list<Invoice> $result */
        $result = $this->findBy([], ['issuedAt' => 'DESC'], $limit, $offset);

        return $result;
    }
}
