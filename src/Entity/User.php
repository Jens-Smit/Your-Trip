<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private string $email;

    /** @var list<string> */
    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column]
    private bool $isVerified = false;

    #[ORM\Column(length: 64, nullable: true, unique: true)]
    private ?string $verificationTokenHash = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $verificationTokenExpiresAt = null;

    #[ORM\Column(length: 64, nullable: true, unique: true)]
    private ?string $passwordResetTokenHash = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $passwordResetTokenExpiresAt = null;

    /** PB-2: Mollie-Kundenreferenz für die Premium-Abrechnung (Datenminimierung: nur die ID). */
    #[ORM\Column(length: 40, nullable: true, unique: true)]
    private ?string $mollieCustomerId = null;

    public function __construct(string $email)
    {
        $this->email = $email;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    /** @return non-empty-string */
    public function getUserIdentifier(): string
    {
        if ($this->email === '') {
            throw new \LogicException('User identifier must not be empty.');
        }

        return $this->email;
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /** @param list<string> $roles */
    public function setRoles(array $roles): void
    {
        $this->roles = $roles;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function eraseCredentials(): void
    {
    }

    public function isVerified(): bool
    {
        return $this->isVerified;
    }

    public function markVerified(): void
    {
        $this->isVerified = true;
        $this->verificationTokenHash = null;
        $this->verificationTokenExpiresAt = null;
    }

    public function getVerificationTokenHash(): ?string
    {
        return $this->verificationTokenHash;
    }

    public function setVerificationToken(string $tokenHash, \DateTimeImmutable $expiresAt): void
    {
        $this->verificationTokenHash = $tokenHash;
        $this->verificationTokenExpiresAt = $expiresAt;
    }

    public function isVerificationTokenValid(\DateTimeImmutable $now): bool
    {
        return $this->verificationTokenHash !== null
            && $this->verificationTokenExpiresAt !== null
            && $this->verificationTokenExpiresAt > $now;
    }

    public function getPasswordResetTokenHash(): ?string
    {
        return $this->passwordResetTokenHash;
    }

    public function setPasswordResetToken(string $tokenHash, \DateTimeImmutable $expiresAt): void
    {
        $this->passwordResetTokenHash = $tokenHash;
        $this->passwordResetTokenExpiresAt = $expiresAt;
    }

    public function isPasswordResetTokenValid(\DateTimeImmutable $now): bool
    {
        return $this->passwordResetTokenHash !== null
            && $this->passwordResetTokenExpiresAt !== null
            && $this->passwordResetTokenExpiresAt > $now;
    }

    public function getMollieCustomerId(): ?string
    {
        return $this->mollieCustomerId;
    }

    public function setMollieCustomerId(?string $mollieCustomerId): void
    {
        $this->mollieCustomerId = $mollieCustomerId;
    }

    public function clearPasswordResetToken(): void
    {
        $this->passwordResetTokenHash = null;
        $this->passwordResetTokenExpiresAt = null;
    }
}
