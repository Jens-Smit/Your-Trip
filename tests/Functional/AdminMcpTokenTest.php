<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\McpToken;
use App\Repository\McpTokenRepository;
use App\Repository\UserRepository;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Verwaltung der MCP-Tokens im Adminbereich (/admin/mcp-tokens, Muster wie
 * bei der Blog-API): Zugriffsschutz, Erstellen mit einmalig angezeigtem
 * Klartext, CSRF-Pflicht, Widerruf und Zusammenspiel mit dem MCP-Endpunkt.
 */
final class AdminMcpTokenTest extends FunctionalTestCase
{
    public function testIndexIsProtectedAgainstAnonymousUsers(): void
    {
        $this->client->request('GET', '/admin/mcp-tokens');

        self::assertResponseRedirects();
    }

    public function testCreateRequiresCsrfToken(): void
    {
        $this->loginAdmin();

        $this->client->request('POST', '/admin/mcp-tokens/new', ['name' => 'Vibe', '_token' => 'ungueltig']);

        self::assertResponseStatusCodeSame(403);
    }

    public function testCreateRejectsTooShortName(): void
    {
        $this->loginAdmin();

        $this->client->request('POST', '/admin/mcp-tokens/new', [
            'name' => 'V',
            '_token' => $this->csrfToken('admin_mcp_token_create'),
        ]);

        self::assertResponseRedirects();
        self::assertSame([], $this->mcpTokenRepository()->findAllOrderedByNewest());
    }

    public function testCreateShowsPlaintextOnceAndAuthenticatesMcpClient(): void
    {
        $this->loginAdmin();
        $csrfToken = $this->csrfTokenFromForm('GET', '/admin/mcp-tokens');

        $this->client->request('POST', '/admin/mcp-tokens/new', ['name' => 'Vibe', '_token' => $csrfToken]);

        self::assertResponseIsSuccessful();

        $plainToken = $this->client->getCrawler()->filter('code#mcp-plain-token')->text();
        self::assertStringStartsWith(McpToken::TOKEN_PREFIX, $plainToken);

        self::assertNotNull($this->mcpTokenRepository()->findActiveByHash(McpToken::hashToken($plainToken)));

        $this->client->request('POST', '/admin/mcp', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$plainToken,
        ], $this->encodeRpc('ping'));

        self::assertResponseIsSuccessful();
    }

    public function testRevokeInvalidatesToken(): void
    {
        $this->loginAdmin();
        $plainToken = $this->createTokenViaUi();

        $repository = $this->mcpTokenRepository();
        $token = $repository->findActiveByHash(McpToken::hashToken($plainToken));
        self::assertInstanceOf(McpToken::class, $token);
        $tokenId = $token->getId();
        self::assertNotNull($tokenId);

        $this->client->request('POST', '/admin/mcp-tokens/'.(string) $tokenId.'/revoke', [
            '_token' => $this->csrfToken('admin_mcp_token_revoke'),
        ]);

        self::assertResponseRedirects();
        self::assertNull($repository->findActiveByHash(McpToken::hashToken($plainToken)));

        $this->client->request('POST', '/admin/mcp', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$plainToken,
        ], $this->encodeRpc('ping'));

        self::assertResponseStatusCodeSame(401);
    }

    private function loginAdmin(): void
    {
        $user = $this->createUser('admin@example.com');
        $user->setRoles(['ROLE_ADMIN']);

        $repository = self::getContainer()->get(UserRepository::class);
        \assert($repository instanceof UserRepository);
        $repository->save($user);

        $this->loginUser($user);
    }

    private function createTokenViaUi(): string
    {
        $this->client->request('POST', '/admin/mcp-tokens/new', [
            'name' => 'Vibe',
            '_token' => $this->csrfToken('admin_mcp_token_create'),
        ]);

        self::assertResponseIsSuccessful();

        return $this->client->getCrawler()->filter('code#mcp-plain-token')->text();
    }

    private function csrfToken(string $tokenId): string
    {
        $manager = self::getContainer()->get(CsrfTokenManagerInterface::class);
        \assert($manager instanceof CsrfTokenManagerInterface);

        return (string) $manager->getToken($tokenId)->getValue();
    }

    private function mcpTokenRepository(): McpTokenRepository
    {
        $repository = self::getContainer()->get(McpTokenRepository::class);
        \assert($repository instanceof McpTokenRepository);

        return $repository;
    }

    private function encodeRpc(string $method): string
    {
        return (string) json_encode(
            ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => []],
            JSON_THROW_ON_ERROR,
        );
    }
}
