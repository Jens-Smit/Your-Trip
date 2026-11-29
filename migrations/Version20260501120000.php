<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\Migrations\AbstractMigration;
use Doctrine\DBAL\Schema\Schema;

/**
 * AP-3: transparency flag on planning sessions marking whether the draft
 * was generated with AI support (used_ai) so the UI can label fallback
 * results transparently.
 */
final class Version20260501120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add used_ai transparency flag to trip planning sessions.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE trip_planning_session ADD used_ai BOOLEAN DEFAULT false NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE trip_planning_session DROP used_ai');
    }
}
