<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AffiliateOfferRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AffiliateOfferRepository::class)]
final class AffiliateOffer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private AffiliatePartner $partner;

    #[ORM\Column(length: 150)]
    private string $title;

    #[ORM\Column(length: 50)]
    private string $category;

    #[ORM\Column(length: 500)]
    private string $targetUrl;

    #[ORM\Column]
    private bool $active = true;

    public function __construct(AffiliatePartner $partner, string $title, string $category, string $targetUrl)
    {
        $this->partner = $partner;
        $this->title = $title;
        $this->category = $category;
        $this->targetUrl = $targetUrl;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPartner(): AffiliatePartner
    {
        return $this->partner;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getTargetUrl(): string
    {
        return $this->targetUrl;
    }

    public function isActive(): bool
    {
        return $this->active;
    }
}
