# Admin-MCP-Endpunkt (/admin/mcp)

Redaktioneller MCP-Server (Model Context Protocol, Streamable HTTP,
JSON-RPC 2.0) für YourTrip. Er ermöglicht KI-Clients (z. B. Vibe/Mistral),
Destinationen, Orte (Gastronomie, Sehenswürdigkeiten, Museen, Kirchen),
Aktivitäten und Unterkünfte zu lesen und ihre Texte zu überarbeiten. Die
Textpflege erfolgt durch den Agenten des Clients; die Anwendung selbst
verwendet dafür weder ihr Planungsmodell noch den eigenen Mistral-API-Key.

## Aktivierung und Betrieb

- Der Endpunkt ist deaktiviert, solange `MCP_ADMIN_TOKEN` leer ist; jede
  Anfrage wird mit 401 abgelehnt.
- Token erzeugen und im Deployment setzen (compose liest `.env`; nur der
  `php`-Service benötigt die Variable):

  ```bash
  php -r "echo 'mcp_'.bin2hex(random_bytes(24));"
  ```

- Authentifizierung: `Authorization: Bearer <MCP_ADMIN_TOKEN>` über die
  eigene stateless Firewall (`App\Security\McpAdminAuthenticator`),
  zeitkonstanter Vergleich per `hash_equals`, keine Sessions, keine Cookies.
- URL in Produktion: `https://your-trip.eu/admin/mcp` (nur `POST` mit
  JSON-RPC 2.0; `GET`/`DELETE` antworten mit 405, der Server ist
  zustandslos).
- Protokoll: MCP Streamable HTTP (Spec 2025-06-18), abwärtskompatibel mit
  2025-03-26 und 2024-11-05. Methoden: `initialize`,
  `notifications/initialized`, `ping`, `tools/list`, `tools/call`.

## Tools

| Tool | Art | Zweck |
| --- | --- | --- |
| get_all_destinations | Lesen | Destinationen mit Zählern (Orte, Aktivitäten, Unterkünfte) |
| get_destination | Lesen | Vollständige Destination inkl. Beschreibung |
| get_places_by_destination | Lesen | Orte je Destination, optional nach Kategorie |
| get_place | Lesen | Vollständiger Ort (Beschreibung, Öffnungszeiten, ...) |
| get_activities_by_destination | Lesen | Aktivitäten je Destination, optional nach Kategorie |
| get_activity | Lesen | Vollständige Aktivität |
| get_accommodations_by_destination | Lesen | Unterkünfte je Destination, optional nach Typ |
| get_categories | Lesen | Gültige Kategorien je Entitätstyp |
| update_destination | Schreiben | Destination überarbeiten (Texte, Metadaten, Veröffentlichung) |
| update_place | Schreiben | Ort überarbeiten (Restaurant, Museum, Kirche, ...) |
| update_activity | Schreiben | Aktivität überarbeiten |
| update_accommodation | Schreiben | Unterkunft überarbeiten |
| create_place | Schreiben | Ort redaktionell anlegen (Slug automatisch) |
| create_activity | Schreiben | Aktivität redaktionell anlegen |

Verhalten der Schreib-Tools:

- Jede Änderung setzt `manualOverride`, damit nachfolgende Geo-Importe
  (GeoNames, OSM/Overpass) die manuell gepflegten Inhalte nicht überschreiben.
- Nicht übergebene Felder bleiben unverändert; optionale Textfelder werden
  mit einer leeren Zeichenkette gelöscht.
- Lösch-Tools gibt es bewusst nicht; Löschungen bleiben im Admin-UI mit
  CSRF-Schutz.
- Neu angelegte Aktivitäten ohne externe Quelle bleiben sichtbar, werden
  aber nicht als KI-Planungsreferenz verwendet (siehe
  `ActivityRepository::findReferencableByDestination`).

Typischer Ablauf (Beispiel: alle Restaurants in Lübeck überarbeiten):

1. `get_all_destinations` -> Slug `luebeck` bestätigen
2. `get_destination {destination: "luebeck"}` -> bestehende Texte lesen
3. `get_places_by_destination {destination: "luebeck", category: "restaurant"}`
4. Je Ort: `get_place {id}` lesen, dann
   `update_place {id, description: "..."}` überarbeiten

## Verbindung als Vibe-Connector

Der Endpunkt ist als eigener MCP-Connector in Vibe/Le Chat einbindbar
(analog zum Portfolio-MCP-Server von jenssmit.de):

1. Token in `.env` des Deployments setzen und Container neu starten.
2. In Vibe einen benutzerdefinierten MCP-Connector anlegen mit der
   Endpunkt-URL `https://your-trip.eu/admin/mcp` und dem Bearer-Token.
3. Danach kann der Assistent die Tools direkt aufrufen, z. B.:
   "Überarbeite die Beschreibung der Destination Lübeck und achte auf
   einheitlichen Ton."

## Sicherheit

- Deaktiviert by default: Ohne `MCP_ADMIN_TOKEN` schlägt jede
  Authentifizierung fehl.
- Keine Sessions, keine Cookies; stateless Bearer-Authentifizierung mit
  `WWW-Authenticate: Bearer` bei 401.
- Token niemals committen; in Produktion mindestens 32 Zeichen Zufall.
- Rotation: Wert austauschen und `php`-Container neu starten; alte
  Verbindungen enden mit der nächsten Anfrage.
- Brute-Force-Ratenlimiting ist bewusst nicht implementiert (Entropie des
  Tokens); Anmeldeversuche lassen sich über die Server-Logs (14 Tage
  rotierend) beobachten.
- Schreibzugriffe sind redaktionell beschränkt (keine Lösch-Tools, keine
  Konten- oder Abrechnungsdaten).

## Tests

`tests/Functional/McpEndpointTest.php` deckt die Authentifizierung
(401 ohne/falschem Token), initialize/tools/list und alle Lese- und
Schreib-Tools ab. Der Test-Token wird über `phpunit.xml.dist`
(`MCP_ADMIN_TOKEN`) gesetzt.
