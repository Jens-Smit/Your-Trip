<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * Authentifiziert Admin-MCP-Clients über den Authorization-Header:
 *
 *     Authorization: Bearer <MCP_ADMIN_TOKEN>
 *
 * MCP-Clients (z. B. Vibe/Mistral, Claude, Cursor) verwalten keine Sessions
 * und benötigen ein statisches, langlebiges Bearer-Credential. Der Vergleich
 * erfolgt zeitkonstant (hash_equals). Ohne konfiguriertes MCP_ADMIN_TOKEN
 * schlägt jede Authentifizierung fehl: Der Endpunkt ist dann deaktiviert.
 */
final class McpAdminAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    public function __construct(
        #[Autowire(env: 'MCP_ADMIN_TOKEN')]
        private readonly string $adminToken = '',
    ) {
    }

    public function supports(Request $request): ?bool
    {
        return preg_match('/^Bearer\s+\S+$/i', (string) $request->headers->get('Authorization', '')) === 1;
    }

    public function authenticate(Request $request): Passport
    {
        if ($this->adminToken === '') {
            throw new CustomUserMessageAuthenticationException('MCP-Endpunkt ist deaktiviert (kein Token konfiguriert).');
        }

        $plainToken = trim((string) preg_replace('/^Bearer\s+/i', '', (string) $request->headers->get('Authorization', '')));

        if (!hash_equals($this->adminToken, $plainToken)) {
            throw new CustomUserMessageAuthenticationException('Ungültiger MCP-Token.');
        }

        return new SelfValidatingPassport(
            new UserBadge(McpAdminUser::IDENTIFIER, static fn (): McpAdminUser => new McpAdminUser()),
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        // Authentifizierung erfolgreich: Request normal weiterverarbeiten
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return $this->unauthorizedResponse();
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return $this->unauthorizedResponse();
    }

    private function unauthorizedResponse(): JsonResponse
    {
        return new JsonResponse(
            [
                'error' => 'Authentifizierung erforderlich',
                'message' => 'Gültiger Bearer-Token im Authorization-Header erforderlich (MCP_ADMIN_TOKEN).',
            ],
            Response::HTTP_UNAUTHORIZED,
            ['WWW-Authenticate' => 'Bearer'],
        );
    }
}
