<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * SR-1 bis SR-3: soziales Ranking und Kommentarmoderation.
 * - Likes auf Aktivitäten und Reiseziele (eindeutig je Nutzer und Ziel).
 * - Kommentare mit Moderationsstatus, -grund, -score und Meldungszähler.
 * - Denormalisierte Ranking-Spalten (likeCount, infoScore, rankScore) an
 *   Activity und Destination; Bestandsdaten starten mit 0 und werden
 *   anschließend einmalig mit app:ranking:recompute befüllt.
 */
final class Version20261221120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Social Ranking: Likes, Kommentare mit KI-Moderation und Ranking-Spalten.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE activity_like (id SERIAL NOT NULL, activity_id INT NOT NULL, user_id INT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX activity_like_activity_user_idx ON activity_like (activity_id, user_id)');
        $this->addSql('CREATE INDEX activity_like_user_idx ON activity_like (user_id)');
        $this->addSql('ALTER TABLE activity_like ADD CONSTRAINT FK_ACTIVITY_LIKE_ACTIVITY FOREIGN KEY (activity_id) REFERENCES activity (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE activity_like ADD CONSTRAINT FK_ACTIVITY_LIKE_USER FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql('CREATE TABLE destination_like (id SERIAL NOT NULL, destination_id INT NOT NULL, user_id INT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX destination_like_destination_user_idx ON destination_like (destination_id, user_id)');
        $this->addSql('CREATE INDEX destination_like_user_idx ON destination_like (user_id)');
        $this->addSql('ALTER TABLE destination_like ADD CONSTRAINT FK_DESTINATION_LIKE_DESTINATION FOREIGN KEY (destination_id) REFERENCES destination (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE destination_like ADD CONSTRAINT FK_DESTINATION_LIKE_USER FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql('CREATE TABLE activity_comment (id SERIAL NOT NULL, activity_id INT NOT NULL, user_id INT NOT NULL, text TEXT NOT NULL, status VARCHAR(20) DEFAULT \'pending\' NOT NULL, moderation_reason VARCHAR(32) DEFAULT NULL, moderation_score DOUBLE PRECISION DEFAULT NULL, moderated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, reported_count INT DEFAULT 0 NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX activity_comment_activity_status_idx ON activity_comment (activity_id, status)');
        $this->addSql('CREATE INDEX activity_comment_status_created_idx ON activity_comment (status, created_at)');
        $this->addSql('ALTER TABLE activity_comment ADD CONSTRAINT FK_ACTIVITY_COMMENT_ACTIVITY FOREIGN KEY (activity_id) REFERENCES activity (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE activity_comment ADD CONSTRAINT FK_ACTIVITY_COMMENT_USER FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('COMMENT ON COLUMN activity_comment.text IS \'(DC2Type:text)\'');

        $this->addSql('ALTER TABLE activity ADD like_count INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE activity ADD info_score INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE activity ADD rank_score INT DEFAULT 0 NOT NULL');

        $this->addSql('ALTER TABLE destination ADD like_count INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE destination ADD info_score INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE destination ADD rank_score INT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE activity DROP COLUMN like_count');
        $this->addSql('ALTER TABLE activity DROP COLUMN info_score');
        $this->addSql('ALTER TABLE activity DROP COLUMN rank_score');
        $this->addSql('ALTER TABLE destination DROP COLUMN like_count');
        $this->addSql('ALTER TABLE destination DROP COLUMN info_score');
        $this->addSql('ALTER TABLE destination DROP COLUMN rank_score');
        $this->addSql('DROP TABLE activity_comment');
        $this->addSql('DROP TABLE activity_like');
        $this->addSql('DROP TABLE destination_like');
    }
}
