<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\DataSourceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A registered external data source (e.g. GeoNames, OpenStreetMap). Keeps
 * provenance, license and attribution information for all imported records.
 */
#[ORM\Entity(repositoryClass: DataSourceRepository::class)]
#[ORM\UniqueConstraint(name: 'data_source_key_idx', columns: ['source_key'])]
class DataSource
{
    public final const GEONAMES = 'geonames';
    public final const OPENSTREETMAP = 'openstreetmap';
    public final const MANUAL = 'manual';
    public final const CSV = 'csv';
    /** M4: KI-seeded activity suggestions (Mistral AI), transparently marked. */
    public final const AI_SEEDED = 'ai_seeded';
    /** Stufe 2: Wikidata als Faktenanker (Labels, Q-IDs, Bilder), Lizenz CC0. */
    public final const WIKIDATA = 'wikidata';
    /** Stufe 3: Wikipedia-Extrakte als Beschreibungstexte, Lizenz CC BY-SA 4.0. */
    public final const WIKIPEDIA = 'wikipedia';
    /** Bilder von Wikimedia Commons (Lizenz je Datei, Attribution wird je Bild gespeichert). */
    public final const WIKIMEDIA_COMMONS = 'wikimedia_commons';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'source_key', length: 50)]
    private string $key;

    #[ORM\Column(length: 100)]
    private string $name;

    #[ORM\Column(length: 200)]
    private string $license;

    #[ORM\Column(length: 300)]
    private string $attribution;

    #[ORM\Column(length: 300, nullable: true)]
    private ?string $termsUrl = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastRunAt = null;

    public function __construct(string $key, string $name, string $license, string $attribution, ?string $termsUrl = null)
    {
        $this->key = $key;
        $this->name = $name;
        $this->license = $license;
        $this->attribution = $attribution;
        $this->termsUrl = $termsUrl;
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

    public function getLicense(): string
    {
        return $this->license;
    }

    public function getAttribution(): string
    {
        return $this->attribution;
    }

    public function getTermsUrl(): ?string
    {
        return $this->termsUrl;
    }

    public function getLastRunAt(): ?\DateTimeImmutable
    {
        return $this->lastRunAt;
    }

    public function updateMetadata(string $name, string $license, string $attribution, ?string $termsUrl): void
    {
        $this->name = $name;
        $this->license = $license;
        $this->attribution = $attribution;
        $this->termsUrl = $termsUrl;
    }

    public function markRun(\DateTimeImmutable $runAt): void
    {
        $this->lastRunAt = $runAt;
    }
}
