<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * RI-10: Affiliate-Angebote um den Kontext transport erweitern
 * (Start-/Ziel-Name, Bezugsdatum). Deep-Link-Parameter einzelner Partner
 * bleiben Betreiber-Verifikation (RI-H-2) - hier wird nur der Kontext
 * gespeichert, nichts vorab behauptet.
 */
final class Version20261202120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'RI-10: Angebotskontext transport (origin/destination/date).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE affiliate_offer ADD context VARCHAR(30) DEFAULT NULL');
        $this->addSql('ALTER TABLE affiliate_offer ADD origin_name VARCHAR(150) DEFAULT NULL');
        $this->addSql('ALTER TABLE affiliate_offer ADD destination_name VARCHAR(150) DEFAULT NULL');
        $this->addSql('ALTER TABLE affiliate_offer ADD context_date DATE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE affiliate_offer DROP context_date');
        $this->addSql('ALTER TABLE affiliate_offer DROP destination_name');
        $this->addSql('ALTER TABLE affiliate_offer DROP origin_name');
        $this->addSql('ALTER TABLE affiliate_offer DROP context');
    }
}
