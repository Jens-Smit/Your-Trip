<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Telefonnummer einer Aktivitaet (OSM-Tag phone/contact:phone), damit der
 * Aktivitaets-Dialog neben Website und Oeffnungszeiten auch einen
 * Reservierungs-/Kontakt-Hinweis anzeigen kann.
 */
final class Version20261224120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Aktivitaeten: optionale Telefonnummer (phone) fuer den Aktivitaets-Dialog.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE activity ADD phone VARCHAR(64) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE activity DROP phone');
    }
}
