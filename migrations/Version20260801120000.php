<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Trip planning requires an authenticated account: planning sessions are
 * linked to the owning user so result/status/save endpoints can enforce
 * ownership. The column stays nullable for legacy anonymous rows, which
 * expire automatically after the 48 h session TTL.
 */
final class Version20260801120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'TripPlanningSession: user_id fuer Login-Pflicht bei der Reiseplanung.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE trip_planning_session ADD user_id INT DEFAULT NULL');
        $this->addSql('CREATE INDEX idx_trip_planning_session_user_id ON trip_planning_session (user_id)');
        $this->addSql('ALTER TABLE trip_planning_session ADD CONSTRAINT fk_planning_session_user FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE trip_planning_session DROP CONSTRAINT fk_planning_session_user');
        $this->addSql('DROP INDEX idx_trip_planning_session_user_id');
        $this->addSql('ALTER TABLE trip_planning_session DROP user_id');
    }
}
