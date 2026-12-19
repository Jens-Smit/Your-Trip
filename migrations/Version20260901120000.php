<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * M1/M2: trip planning waits for the destination enrichment and can
 * reference enrichment activities:
 * - trip_planning_session.message stores the user-facing progress or
 *   failure message (e.g. "enrichment still running").
 * - trip_activity.activity_id links a planned entry to the enrichment
 *   activity the AI draft referenced.
 */
final class Version20260901120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Planungssession: message-Spalte fuer Warte-/Fehlermeldungen; trip_activity: Aktivitaets-Verweis.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE trip_planning_session ADD message VARCHAR(500) DEFAULT NULL');
        $this->addSql('ALTER TABLE trip_activity ADD activity_id INT DEFAULT NULL');
        $this->addSql('CREATE INDEX idx_trip_activity_activity_id ON trip_activity (activity_id)');
        $this->addSql('ALTER TABLE trip_activity ADD CONSTRAINT fk_trip_activity_activity FOREIGN KEY (activity_id) REFERENCES activity (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE trip_activity DROP CONSTRAINT fk_trip_activity_activity');
        $this->addSql('DROP INDEX idx_trip_activity_activity_id');
        $this->addSql('ALTER TABLE trip_activity DROP activity_id');
        $this->addSql('ALTER TABLE trip_planning_session DROP message');
    }
}
