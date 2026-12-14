<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PlanRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * PB-2: Premium-Plan (monthly, annual). Werkwerte werden als Fixtures
 * gepflegt; die bei der Abrechnung wirksamen Preise stammen zur Laufzeit
 * aus der Konfiguration (Env), damit die Preisfindung beim Betreiber
 * bleibt (PREMIUM_PRICE_*_CENTS).
 */
#[ORM\Entity(repositoryClass: PlanRepository::class)]
#[ORM\Table(name: 'plan')]
#[ORM\UniqueConstraint(name: 'plan_key_unique', columns: ['key'])]
class Plan
{
    public const string KEY_MONTHLY = 'monthly';
    public const string KEY_ANNUAL = 'annual';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    private string $key;

    #[ORM\Column(length: 100)]
    private string $name;

    #[ORM\Column]
    private int $priceCents;

    #[ORM\Column]
    private int $intervalMonths;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column]
    private int $sortOrder = 0;

    public function __construct(string $key, string $name, int $priceCents, int $intervalMonths, int $sortOrder)
    {
        $this->key = $key;
        $this->name = $name;
        $this->priceCents = $priceCents;
        $this->intervalMonths = $intervalMonths;
        $this->sortOrder = $sortOrder;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPriceCents(): int
    {
        return $this->priceCents;
    }

    public function getIntervalMonths(): int
    {
        return $this->intervalMonths;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }
}
