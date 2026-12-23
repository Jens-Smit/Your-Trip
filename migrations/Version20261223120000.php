<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Aktivitaeten lassen sich redaktionell deaktivieren, ohne sie zu loeschen:
 * published=false blendet eine Aktivitaet aus allen oeffentlichen Listen,
 * Zaehlern und der KI-Planungsreferenz aus; importierende Laeufe bleiben
 * unberuehrt (Bestand bleibt sichtbar, Default true).
 */
final class Version20261223120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Aktivitaeten: published-Flag fuer die redaktionelle Deaktivierung (MCP/Admin).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE activity ADD published BOOLEAN DEFAULT true NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE activity DROP published');
    }
}
