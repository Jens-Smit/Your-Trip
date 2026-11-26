<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AffiliateClickRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AffiliateClickRepository::class)]
final class AffiliateClick
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private AffiliateOffer $offer;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $clickedAt;

    public function __construct(AffiliateOffer $offer, \DateTimeImmutable $clickedAt)
    {
        $this->offer = $offer;
        $this->clickedAt = $clickedAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOffer(): AffiliateOffer
    {
        return $this->offer;
    }

    public function getClickedAt(): \DateTimeImmutable
    {
        return $this->clickedAt;
    }
}
