<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\McpToken;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<McpToken>
 */
class McpTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, McpToken::class);
    }

    /**
     * Findet einen aktiven (nicht widerrufenen) Token anhand seines
     * SHA-256-Hashes; Grundlage der Bearer-Authentifizierung am
     * Admin-MCP-Endpunkt (/admin/mcp).
     */
    public function findActiveByHash(string $tokenHash): ?McpToken
    {
        $token = $this->createQueryBuilder('t')
            ->andWhere('t.tokenHash = :hash')
            ->andWhere('t.revokedAt IS NULL')
            ->setParameter('hash', $tokenHash)
            ->getQuery()
            ->getOneOrNullResult();

        return $token instanceof McpToken ? $token : null;
    }

    /**
     * Alle Tokens für die Admin-Übersicht (/admin/mcp-tokens), neueste zuerst.
     *
     * @return list<McpToken>
     */
    public function findAllOrderedByNewest(): array
    {
        /** @var list<McpToken> $tokens */
        $tokens = $this->createQueryBuilder('t')
            ->orderBy('t.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $tokens;
    }
}
