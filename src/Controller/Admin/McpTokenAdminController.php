<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AbstractController;
use App\Entity\McpToken;
use App\Entity\User;
use App\Repository\McpTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Verwaltung der MCP-Tokens im Adminbereich (Muster wie bei der Blog-API
 * jenssmit.de, siehe docs/MCP.md):
 *
 *   GET  /admin/mcp-tokens               Übersicht, Formular zum Erstellen
 *   POST /admin/mcp-tokens/new           Token erstellen (Klartext nur einmal)
 *   POST /admin/mcp-tokens/{id}/revoke   Token widerrufen
 *
 * Die Seiten laufen über die normale Session-Firewall (main) mit ROLE_ADMIN
 * und CSRF-Schutz; die stateless MCP-Firewall (^/admin/mcp$) bleibt davon
 * unberührt. Gespeichert wird nur der SHA-256-Hash des Klartext-Tokens.
 */
#[Route('/admin/mcp-tokens')]
final class McpTokenAdminController extends AbstractController
{
    public function __construct(
        private readonly McpTokenRepository $mcpTokenRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'app_admin_mcp_tokens', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function index(): Response
    {
        $response = $this->render('admin/mcp_tokens/index.html.twig', [
            'tokens' => $this->mcpTokenRepository->findAllOrderedByNewest(),
        ]);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    #[Route('/new', name: 'app_admin_mcp_tokens_create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request): Response
    {
        $this->assertCsrfTokenValid('admin_mcp_token_create', (string) $request->request->get('_token', ''));

        $name = trim((string) $request->request->get('name', ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 255) {
            $this->addFlash('error', 'Bitte einen Namen mit 2 bis 255 Zeichen angeben.');

            return $this->redirectToRoute('app_admin_mcp_tokens');
        }

        $user = $this->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedHttpException('Admin-Konto erforderlich.');
        }

        $plainToken = McpToken::generateTokenValue();

        $mcpToken = new McpToken();
        $mcpToken->setName($name);
        $mcpToken->setTokenHash(McpToken::hashToken($plainToken));
        $mcpToken->setUser($user);
        $mcpToken->setCreatedAt(new \DateTimeImmutable());

        $this->entityManager->persist($mcpToken);
        $this->entityManager->flush();

        // Klartext-Token nur in dieser Antwort ausgeben, danach nie wieder
        // (keine Ablage in Session, Log oder Cache).
        $response = $this->render('admin/mcp_tokens/created.html.twig', [
            'mcpToken' => $mcpToken,
            'plainToken' => $plainToken,
        ]);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    #[Route('/{id}/revoke', name: 'app_admin_mcp_tokens_revoke', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function revoke(int $id, Request $request): Response
    {
        $this->assertCsrfTokenValid('admin_mcp_token_revoke', (string) $request->request->get('_token', ''));

        $mcpToken = $this->mcpTokenRepository->find($id);
        if (!$mcpToken instanceof McpToken) {
            throw new NotFoundHttpException('Token nicht gefunden.');
        }

        if (!$mcpToken->isRevoked()) {
            $mcpToken->revoke();
            $this->entityManager->flush();
            $this->addFlash('success', sprintf('Token "%s" wurde widerrufen und ist ab sofort ungültig.', (string) $mcpToken->getName()));
        } else {
            $this->addFlash('error', 'Token war bereits widerrufen.');
        }

        return $this->redirectToRoute('app_admin_mcp_tokens');
    }
}
