<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Requirement 4: freely licensed images for destinations on the start page.
 * Image URL, attribution and license are stored together so that every
 * displayed image keeps its license information; imageFetchedAt allows a
 * freshness window for re-fetching.
 */
final class Version20260701120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Destination: Bild-URL, Attribution und Lizenz fuer lizenzfreie Startseiten-Bilder.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE destination ADD image_url VARCHAR(512) DEFAULT NULL');
        $this->addSql('ALTER TABLE destination ADD image_attribution TEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE destination ADD image_license VARCHAR(64) DEFAULT NULL');
        $this->addSql('ALTER TABLE destination ADD image_fetched_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE destination DROP image_url');
        $this->addSql('ALTER TABLE destination DROP image_attribution');
        $this->addSql('ALTER TABLE destination DROP image_license');
        $this->addSql('ALTER TABLE destination DROP image_fetched_at');
    }
}
