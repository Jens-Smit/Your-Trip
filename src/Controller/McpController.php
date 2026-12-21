<?php

declare(strict_types=1);

namespace App\Controller;

use App\Mcp\McpServer;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Admin-MCP-Endpunkt (Streamable HTTP Transport, MCP 2025-06-18) für die
 * redaktionelle Pflege der Reiseziel-Daten durch KI-Clients (z. B. Vibe/
 * Mistral), siehe docs/MCP.md.
 *
 *   POST   /admin/mcp  JSON-RPC-Anfragen (initialize, tools/list, tools/call)
 *   GET    /admin/mcp  405 (kein server-seitiger SSE-Stream)
 *   DELETE /admin/mcp  405 (zustandslos, keine Sessions)
 *
 * Die Authentifizierung erfolgt über den Authorization-Header
 * (Bearer <MCP-Token>) durch den McpAdminAuthenticator in der eigenen
 * stateless Firewall; Tokens werden im Adminbereich (/admin/mcp-tokens)
 * erstellt und widerrufen (mcp_token-Tabelle, SHA-256-Hash). Ohne aktiven
 * Token bleibt der Endpunkt vollständig deaktiviert (401).
 */
final class McpController extends AbstractController
{
    #[Route('/admin/mcp', name: 'app_admin_mcp', methods: ['POST'])]
    public function __invoke(Request $request, McpServer $server): Response
    {
        // Firewall und access_control sichern den Endpunkt; Sicherheitsnetz
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $content = $request->getContent();

        if ($content === '') {
            return $this->jsonRpcError(null, -32600, 'Leere Anfrage.', Response::HTTP_BAD_REQUEST);
        }

        try {
            $message = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->jsonRpcError(null, -32700, 'Parse-Fehler: Ungültiges JSON.', Response::HTTP_BAD_REQUEST);
        }

        // Batch (Array von Nachrichten) vs. einzelne Nachricht
        if (is_array($message) && array_is_list($message) && $message !== []) {
            /** @var array<int, array<string, mixed>> $batch */
            $batch = $message;
            $responses = $server->handleBatch($batch);

            if ($responses === []) {
                // Nur Notifications enthalten: keine Antwort
                return new Response('', Response::HTTP_ACCEPTED);
            }

            return new JsonResponse(
                $responses,
                Response::HTTP_OK,
                ['MCP-Protocol-Version' => McpServer::LATEST_PROTOCOL_VERSION],
            );
        }

        if (!is_array($message)) {
            return $this->jsonRpcError(null, -32600, 'Ungültige JSON-RPC-Nachricht.', Response::HTTP_BAD_REQUEST);
        }

        /** @var array<string, mixed> $singleMessage */
        $singleMessage = $message;
        $response = $server->handleMessage($singleMessage);

        if ($response === null) {
            // Notification: keine Antwort senden
            return new Response('', Response::HTTP_ACCEPTED);
        }

        return new JsonResponse(
            $response,
            Response::HTTP_OK,
            ['MCP-Protocol-Version' => McpServer::LATEST_PROTOCOL_VERSION],
        );
    }

    #[Route('/admin/mcp', name: 'app_admin_mcp_get', methods: ['GET'])]
    public function getEndpoint(): Response
    {
        // Kein server-initiierter SSE-Stream: 405 gemäß Streamable-HTTP-Spezifikation
        return new JsonResponse(
            ['error' => 'GET wird nicht unterstützt. Verwende POST mit JSON-RPC-Nachrichten.'],
            Response::HTTP_METHOD_NOT_ALLOWED,
            ['Allow' => 'POST'],
        );
    }

    #[Route('/admin/mcp', name: 'app_admin_mcp_delete', methods: ['DELETE'])]
    public function terminate(): Response
    {
        // Zustandsloser Server ohne Sessions: 405 gemäß Streamable-HTTP-Spezifikation
        return new JsonResponse(
            ['error' => 'Der Server verwaltet keine Sessions.'],
            Response::HTTP_METHOD_NOT_ALLOWED,
            ['Allow' => 'POST'],
        );
    }

    /**
     * @param int|string|null $id
     */
    private function jsonRpcError(int|string|null $id, int $code, string $message, int $status): JsonResponse
    {
        return new JsonResponse(
            [
                'jsonrpc' => '2.0',
                'id' => $id,
                'error' => [
                    'code' => $code,
                    'message' => $message,
                ],
            ],
            $status,
        );
    }
}
