<?php

declare(strict_types=1);

namespace App\Mcp;

use Psr\Log\LoggerInterface;

/**
 * Implementiert den MCP-Streamable-HTTP-Transport (JSON-RPC 2.0) für den
 * redaktionellen Admin-Zugriff auf die Reiseziel-Daten.
 *
 * Unterstützte Methoden:
 *   - initialize                (Handshake, Protokollversion aushandeln)
 *   - notifications/initialized (Bestätigung)
 *   - ping                      (Lebenszeichen)
 *   - tools/list                (Tool-Definitionen inkl. JSON-Schema)
 *   - tools/call                (Tool-Ausführung)
 *
 * Der Server ist bewusst zustandslos (keine Server-Sessions, kein
 * SSE-Stream für GET): Jede Anfrage wird eigenständig über die eigene
 * Firewall authentifiziert (McpAdminAuthenticator, Bearer-Token). Der
 * Endpunkt ermöglicht KI-Clients (z. B. Vibe/Mistral) die redaktionelle
 * Pflege, damit Textüberarbeitungen ohne Nutzung des eigenen
 * Mistral-API-Keys der Anwendung erfolgen (siehe docs/MCP.md).
 */
final class McpServer
{
    public const string SERVER_NAME = 'YourTrip Admin MCP';
    public const string SERVER_VERSION = '1.0.0';
    public const string LATEST_PROTOCOL_VERSION = '2025-06-18';

    private const array SUPPORTED_PROTOCOL_VERSIONS = [
        self::LATEST_PROTOCOL_VERSION,
        '2025-03-26',
        '2024-11-05',
    ];

    public function __construct(
        private readonly McpToolProvider $toolProvider,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Verarbeitet eine einzelne JSON-RPC-Nachricht.
     *
     * @param array<string, mixed> $message
     *
     * @return array<string, mixed>|null Antwort-Objekt oder null bei Notification
     */
    public function handleMessage(array $message): ?array
    {
        if (($message['jsonrpc'] ?? null) !== '2.0' || !isset($message['method']) || !is_string($message['method'])) {
            return $this->error(null, -32600, 'Ungültige JSON-RPC-Nachricht.');
        }

        $rawId = $message['id'] ?? null;
        $id = (is_int($rawId) || is_string($rawId)) ? $rawId : null;

        // Notifications (keine id) bekommen keine Antwort
        if ($id === null) {
            return null;
        }

        $method = $message['method'];
        /** @var array<string, mixed> $params */
        $params = is_array($message['params'] ?? null) ? $message['params'] : [];

        try {
            switch ($method) {
                case 'initialize':
                    return $this->result($id, $this->initialize($params));

                case 'notifications/initialized':
                    // Notification mit id: leeres Resultat gemäß Spezifikation
                    return $this->result($id, new \stdClass());

                case 'ping':
                    return $this->result($id, new \stdClass());

                case 'tools/list':
                    return $this->result($id, ['tools' => $this->toolProvider->definitions()]);

                case 'tools/call':
                    return $this->result($id, $this->callTool($params));

                default:
                    return $this->error($id, -32601, sprintf('Methode nicht unterstützt: %s', $method));
            }
        } catch (\InvalidArgumentException $e) {
            // Ungültige Argumente (inkl. unbekanntes Tool)
            return $this->error($id, -32602, $e->getMessage());
        } catch (\Throwable $e) {
            // Ursache protokollieren, Client erhält keine Interna
            $this->logger?->error('MCP interner Fehler: {message} in {file}:{line}', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'exception' => $e,
            ]);

            return $this->error($id, -32603, 'Interner Serverfehler.');
        }
    }

    /**
     * Verarbeitet eine JSON-RPC-Batch-Nachricht (Array von Nachrichten).
     *
     * @param array<int, mixed> $messages
     *
     * @return array<int, array<string, mixed>> Antworten (leer bei nur Notifications)
     */
    public function handleBatch(array $messages): array
    {
        $responses = [];
        foreach ($messages as $message) {
            if (!is_array($message)) {
                continue;
            }
            /** @var array<string, mixed> $single */
            $single = $message;
            $response = $this->handleMessage($single);
            if ($response !== null) {
                $responses[] = $response;
            }
        }

        return $responses;
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    private function initialize(array $params): array
    {
        $requestedVersion = $params['protocolVersion'] ?? null;
        $protocolVersion = is_string($requestedVersion) && \in_array($requestedVersion, self::SUPPORTED_PROTOCOL_VERSIONS, true)
            ? $requestedVersion
            : self::LATEST_PROTOCOL_VERSION;

        return [
            'protocolVersion' => $protocolVersion,
            'capabilities' => [
                'tools' => [
                    'listChanged' => false,
                ],
            ],
            'serverInfo' => [
                'name' => self::SERVER_NAME,
                'version' => self::SERVER_VERSION,
            ],
            'instructions' => 'YourTrip Admin-MCP: redaktionelle Pflege von Destinationen, Orten (Gastronomie, Sehenswürdigkeiten, Museen, Kirchen und mehr), Aktivitäten und Unterkünften. Typischer Ablauf: get_all_destinations -> get_destination -> get_places_by_destination/get_activities_by_destination -> get_place/get_activity -> update_place/update_activity. Schreibende Tools setzen manualOverride und schützen so manuelle Texte vor dem Überschreiben durch Importe.',
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    private function callTool(array $params): array
    {
        $name = $params['name'] ?? null;
        if (!is_string($name) || $name === '') {
            throw new \InvalidArgumentException('params.name: Tool-Name erforderlich.');
        }

        /** @var array<string, mixed> $arguments */
        $arguments = $params['arguments'] ?? [];
        if (!is_array($arguments)) {
            throw new \InvalidArgumentException('params.arguments: Objekt erwartet.');
        }

        try {
            $result = $this->toolProvider->call($name, $arguments);

            return [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => (string) json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    ],
                ],
                'isError' => false,
            ];
        } catch (\RuntimeException $e) {
            // Fachlicher Fehler im Tool: als Fehlerergebnis melden (kein Transportfehler)
            return [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => (string) json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    ],
                ],
                'isError' => true,
            ];
        }
    }

    /**
     * @param int|string|null $id
     * @param array<string, mixed>|\stdClass $result
     *
     * @return array<string, mixed>
     */
    private function result(int|string|null $id, array|\stdClass $result): array
    {
        return [
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => $result,
        ];
    }

    /**
     * @param int|string|null $id
     *
     * @return array<string, mixed>
     */
    private function error(int|string|null $id, int $code, string $message): array
    {
        return [
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ];
    }
}
