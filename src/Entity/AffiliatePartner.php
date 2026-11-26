<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AffiliatePartnerRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AffiliatePartnerRepository::class)]
final class AffiliatePartner
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $name;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $allowedHosts;

    #[ORM\Column]
    private bool $active = true;

    /** @param list<string> $allowedHosts */
    public function __construct(string $name, array $allowedHosts)
    {
        $this->name = $name;
        $this->allowedHosts = $allowedHosts;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /** @return list<string> */
    public function getAllowedHosts(): array
    {
        return $this->allowedHosts;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function allowsHost(string $host): bool
    {
        $normalized = mb_strtolower(trim($host));

        return in_array($normalized, $this->allowedHosts, true);
    }
}
