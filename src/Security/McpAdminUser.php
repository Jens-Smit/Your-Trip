<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * System-Identität für den Admin-MCP-Endpunkt. Die Authentifizierung erfolgt
 * allein über das Bearer-Token (McpAdminAuthenticator); es wird bewusst kein
 * Benutzerkonto der Anwendung gekoppelt. MCP-Änderungen werden über das
 * manualOverride-Flag an den Entities selbst markiert.
 */
final class McpAdminUser implements UserInterface
{
    public const string IDENTIFIER = 'mcp-admin';

    public function getUserIdentifier(): string
    {
        return self::IDENTIFIER;
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        return ['ROLE_ADMIN'];
    }

    public function eraseCredentials(): void
    {
    }
}
