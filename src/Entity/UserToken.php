<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UserTokenRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Single-use, time-limited token for e-mail verification and password reset.
 * Only a hash of the secret is stored; the selector is a non-secret lookup key.
 */
#[ORM\Entity(repositoryClass: UserTokenRepository::class)]
#[ORM\Table(name: 'user_token')]
#[ORM\UniqueConstraint(name: 'user_token_selector_idx', columns: ['selector'])]
class UserToken
{
    public final const PURPOSE_EMAIL_VERIFY = 'email_verify';
    public final const PURPOSE_PASSWORD_RESET = 'password_reset';

    public final const TTL_MINUTES = 60;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 20)]
    private string $purpose;

    #[ORM\Column(length: 32)]
    private string $selector;

    #[ORM\Column(length: 64)]
    private string $tokenHash;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $expiresAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $usedAt = null;

    public function __construct(User $user, string $purpose, string $selector, string $tokenHash)
    {
        if (!in_array($purpose, [self::PURPOSE_EMAIL_VERIFY, self::PURPOSE_PASSWORD_RESET], true)) {
            throw new \InvalidArgumentException('Invalid token purpose.');
        }

        $this->user = $user;
        $this->purpose = $purpose;
        $this->selector = $selector;
        $this->tokenHash = $tokenHash;
        $this->expiresAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'))
            ->modify(sprintf('+%d minutes', self::TTL_MINUTES));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getPurpose(): string
    {
        return $this->purpose;
    }

    public function getSelector(): string
    {
        return $this->selector;
    }

    public function getTokenHash(): string
    {
        return $this->tokenHash;
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function isUsed(): bool
    {
        return $this->usedAt !== null;
    }

    public function isExpired(): bool
    {
        return $this->expiresAt < new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function matches(string $token): bool
    {
        return hash_equals($this->tokenHash, hash('sha256', $token));
    }

    public function markUsed(): void
    {
        if ($this->isUsed()) {
            throw new \LogicException('Token already used.');
        }

        $this->usedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
