<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\McpToken;
use App\Repository\McpTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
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
 *     Authorization: Bearer mcp_<token>
 *
 * MCP-Clients (z. B. Vibe/Mistral, Claude, Cursor) verwalten keine Sessions
 * und benötigen statische, langlebige Bearer-Credentials. Tokens werden im
 * Adminbereich (/admin/mcp-tokens) erstellt und verwaltet; geprüft wird der
 * SHA-256-Hash gegen die mcp_token-Tabelle. Der Klartext wird nie
 * gespeichert. Ohne gültigen, nicht widerrufenen Token schlägt jede
 * Authentifizierung fehl: Der Endpunkt ist dann deaktiviert.
 */
final class McpAdminAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    public function __construct(
        private readonly McpTokenRepository $mcpTokenRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function supports(Request $request): ?bool
    {
        return preg_match('/^Bearer\s+\S+$/i', (string) $request->headers->get('Authorization', '')) === 1;
    }

    public function authenticate(Request $request): Passport
    {
        $plainToken = trim((string) preg_replace('/^Bearer\s+/i', '', (string) $request->headers->get('Authorization', '')));

        if (!str_starts_with($plainToken, McpToken::TOKEN_PREFIX)) {
            throw new CustomUserMessageAuthenticationException('Ungültiger MCP-Token.');
        }

        $mcpToken = $this->mcpTokenRepository->findActiveByHash(McpToken::hashToken($plainToken));

        if ($mcpToken === null) {
            throw new CustomUserMessageAuthenticationException('Ungültiger oder widerrufener MCP-Token.');
        }

        // Letzte Nutzung protokollieren (Auditierbarkeit, ohne Klartext).
        $mcpToken->setLastUsedAt(new \DateTimeImmutable());
        $this->entityManager->flush();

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
                'message' => 'Gültiger Bearer-Token im Authorization-Header erforderlich (Verwaltung: /admin/mcp-tokens).',
            ],
            Response::HTTP_UNAUTHORIZED,
            ['WWW-Authenticate' => 'Bearer'],
        );
    }
}
