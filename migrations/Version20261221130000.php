<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Admin-MCP-Endpunkt: Tokens für KI-Clients (z. B. Vibe/Mistral) am
 * redaktionellen Endpunkt /admin/mcp. Verwaltung über den Adminbereich
 * (/admin/mcp-tokens); gespeichert wird nur ein SHA-256-Hash des
 * Klartext-Tokens, nie der Klartext selbst. Widerruf über revoked_at,
 * Ersteller-Audit und letzte Nutzung je Token.
 */
final class Version20261221130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Admin-MCP: Token-Tabelle mcp_token für die Bearer-Authentifizierung des Endpunkts /admin/mcp.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE mcp_token (id SERIAL NOT NULL, name VARCHAR(255) NOT NULL, token_hash VARCHAR(64) NOT NULL, user_id INT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, last_used_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, revoked_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_mcp_token_hash ON mcp_token (token_hash)');
        $this->addSql('CREATE INDEX mcp_token_user_idx ON mcp_token (user_id)');
        $this->addSql('ALTER TABLE mcp_token ADD CONSTRAINT fk_mcp_token_user FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE mcp_token');
    }
}
