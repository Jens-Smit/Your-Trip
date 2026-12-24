# Admin-MCP-Endpunkt (/admin/mcp)

Redaktioneller MCP-Server (Model Context Protocol, Streamable HTTP,
JSON-RPC 2.0) für YourTrip. Er ermöglicht KI-Clients (z. B. Vibe/Mistral),
Destinationen, Orte (Gastronomie, Sehenswürdigkeiten, Museen, Kirchen),
Aktivitäten und Unterkünfte zu lesen, ihre Texte zu überarbeiten und neue
Destinationen, Orte und Aktivitäten redaktionell anzulegen. Die
Textpflege erfolgt durch den Agenten des Clients; die Anwendung selbst
verwendet dafür weder ihr Planungsmodell noch den eigenen Mistral-API-Key.

## Tokens und Aktivierung

- Tokens werden ausschließlich im Adminbereich verwaltet:
  `/admin/mcp-tokens` (nur `ROLE_ADMIN`, Session-Authentifizierung und CSRF-Schutz; Link im Benutzermenü unter „KI-Tokens“). Das Muster entspricht der Token-Verwaltung der Blog-API (jenssmit.de).
- Erstellen: Namen vergeben (z. B. „Vibe“) und Formular absenden. Der
  Klartext-Token (Präfix `mcp_`, 48 Hex-Zeichen kryptografischer Zufall) wird
  genau einmal auf der Folgeseite angezeigt und muss sofort gesichert
  werden; gespeichert wird nur sein SHA-256-Hash (`mcp_token`-Tabelle).
- Widerrufen: In der Übersicht je Token per Knopf; ab dem nächsten Request
  antwortet der Endpunkt mit 401.
- Übersicht: Name, Ersteller, Erstelldatum, letzte Nutzung und Status je
  Token (die letzte Nutzung wird bei jeder authentifizierten Anfrage
  protokolliert).
- Der Endpunkt ist ohne aktiven Token vollständig deaktiviert; jede Anfrage
  wird mit 401 abgelehnt. Kein Env-Handgriff, kein Neustart: Die Tabelle
  `mcp_token` wird per Doctrine-Migration angelegt, die Verwaltung läuft im
  normalen Adminbereich.
- Authentifizierung: `Authorization: Bearer <MCP-Token>` über die eigene
  stateless Firewall (`AppSecurityMcpAdminAuthenticator`), Hash-Abfrage gegen die
  `mcp_token`-Tabelle, keine Sessions, keine Cookies.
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
| update_destination | Schreiben | Destination überarbeiten (Texte, Land, Metadaten, Wikidata-ID, Website, Titelbild, Veröffentlichung) |
| enrich_destination | Schreiben | Touristische Anreicherung einer Destination asynchron auslösen (optional mit force) |
| update_place | Schreiben | Ort überarbeiten (Restaurant, Museum, Kirche, ...; inkl. Bildpflege) |
| update_activity | Schreiben | Aktivität überarbeiten (inkl. Deaktivieren über `published`; inkl. Bildpflege) |
| delete_activity | Schreiben | Aktivität endgültig löschen (Hard Delete; Likes/Kommentare mitgelöscht) |
| update_accommodation | Schreiben | Unterkunft überarbeiten |
| create_destination | Schreiben | Destination redaktionell anlegen (eindeutiger Slug, Texte, Koordinaten, Empfehlungstage, Veröffentlichung) |
| create_place | Schreiben | Ort redaktionell anlegen (Slug automatisch, optional mit Bild) |
| create_activity | Schreiben | Aktivität redaktionell anlegen (optional mit Bild) |

Verhalten der Schreib-Tools:

- Jede Änderung setzt `manualOverride`, damit nachfolgende Geo-Importe
  (GeoNames, OSM/Overpass) die manuell gepflegten Inhalte nicht überschreiben.
- `create_destination` legt eine neue Destination mit den Pflichtfeldern
  `slug` (eindeutig, Kleinbuchstaben, Ziffern, Bindestriche), `name`,
  `country` (Klartext statt ISO-Code), `tagline`, `description` und
  `bestSeason` an. Koordinaten, `recommendedStayDays` (Standard 2) und
  `published` (Standard veröffentlicht) sind optional. Die Destination
  erscheint mit `manualOverride`; Orte, Aktivitäten und Unterkünfte lassen
  sich danach direkt anlegen oder per Geo-Import/Anreicherung nachliefern.
- Nicht übergebene Felder bleiben unverändert; optionale Textfelder werden
  mit einer leeren Zeichenkette gelöscht.
- `update_destination` kann zusätzlich Land (Klartext statt ISO-Code),
  `wikidataId` (Format `Q` + Ziffern), `website`, Titelbild (`imageUrl` mit
  zwingender `imageAttribution` und `imageLicense`) sowie `resetImage`
  setzen. Eine geänderte `wikidataId` leert die daraus abgeleiteten Felder
  (Website, Commons-Kategorie, P18-Bildtitel), damit die nächste
  Anreicherung sie aus der korrekten Entity lädt; `resetImage` löscht das
  Titelbild, setzt den Negativ-Cache der Bildsuche zurück und stuft das
  bisherige Galerie-Hauptbild ab, sodass der Bild-Backfill (`app:images:backfill`)
  ein neues, zur korrekten Entity passendes Motiv nachlädt.
  Ein vorhandenes manuelles Titelbild überschreibt der automatische
  Bild-Backfill nie: `manualOverride` schützt es dauerhaft, nur
  `resetImage` startet die Kette erneut. Ohne manuelles Bild bevorzugt die
  Kette das P18-Motiv des redaktionell gepflegten Wahrzeichens der
  Destination (Flagship-Place, siehe
  `PlaceRepository::findFlagshipForDestinationImage`) vor dem oft
  generischen Stadtbild.
- `enrich_destination` löst die Anreicherung einer Destination aus
  (Overpass/Photon für Orte, Unterkünfte, Aktivitäten; Wikidata/Wikipedia für
  Fakten und Texte; Wikimedia Commons für das Titelbild). Der Aufruf
  funktioniert wie `app:destination:enrich`: die Nachricht läuft asynchron
  über Messenger, der Lauf wird unter `geo_import_run` (Scope `enrich`)
  protokolliert, und `manualOverride` geschützte Texte werden nie
  überschrieben. Limits: ohne `force` wird eine Destination innerhalb des
  Frische-Fensters (`app.enrich.ttl_days`, Standard 1 Tag) übersprungen;
  je Lauf maximal 50 Items je Typ im 15-km-Radius
  (`app.enrich.max_items_per_type`, `app.enrich.search_radius_meters`),
  maximal `WIKI_MAX_ITEM_LOOKUPS` Wikipedia-Lookups für Orte/Aktivitäten
  (Standard 10) und bei fehlgeschlagener Bildsuche ein eskalierender
  Negativ-Cache (1/7/30 Tage).
- Lösch-Tools gibt es bewusst nur für Aktivitäten (`delete_activity`, Hard
  Delete mit CASCADE auf Likes/Kommentare, für nicht-touristische Einträge);
  alle übrigen Löschungen bleiben im Admin-UI mit CSRF-Schutz. Reversibel ist
  die Deaktivierung: `update_activity` mit `published=false` blendet eine
  Aktivität aus allen öffentlichen Listen, Zählern und der
  KI-Planungsreferenz aus, ohne sie zu löschen.
- Neu angelegte Aktivitäten ohne externe Quelle bleiben sichtbar, werden
  aber nicht als KI-Planungsreferenz verwendet (siehe
  `ActivityRepository::findReferencableByDestination`).
- Bildpflege für Orte und Aktivitäten: `update_place`/`update_activity`
  setzen mit `imageUrl` (http/https) ein Bild, `imageAttribution` und
  `imageLicense` sind dabei Pflicht; eine leere `imageUrl` löscht das Bild.
  `create_place`/`create_activity` nehmen dieselben Bildfelder optional
  direkt beim Anlegen mit. `get_place`/`get_activity` liefern `imageUrl`,
  `imageAttribution` und `imageLicense` zurück (ansehen), und das
  Frontend zeigt gepflegte Bilder mit Bildnachweis (Ortsseite,
  Aktivitätsseite, Ortskarten der Destination).

Typischer Ablauf (Beispiel: alle Restaurants in Lübeck überarbeiten):

1. `get_all_destinations` -> Slug `luebeck` bestätigen
2. `get_destination {destination: "luebeck"}` -> bestehende Texte lesen
3. `get_places_by_destination {destination: "luebeck", category: "restaurant"}`
4. Je Ort: `get_place {id}` lesen, dann
   `update_place {id, description: "..."}` überarbeiten

## Verbindung als Vibe-Connector

Der Endpunkt ist als eigener MCP-Connector in Vibe/Le Chat einbindbar
(analog zum Portfolio-MCP-Server von jenssmit.de):

1. Als Administrator unter `/admin/mcp-tokens` einen Token erstellen
   (z. B. Name „Vibe“) und den Klartext sofort kopieren.
2. In Vibe einen benutzerdefinierten MCP-Connector anlegen mit der
   Endpunkt-URL `https://your-trip.eu/admin/mcp` und dem Bearer-Token.
3. Danach kann der Assistent die Tools direkt aufrufen, z. B.:
   „Überarbeite die Beschreibung der Destination Lübeck und achte auf
   einheitlichen Ton.“
4. Rotation: alten Token in der Übersicht widerrufen, neuen erstellen und
   den Connector in Vibe aktualisieren; die alte Verbindung endet mit der
   nächsten Anfrage (401).

## Sicherheit

- Deaktiviert by default: Ohne aktiven Token in der `mcp_token`-Tabelle
  schlägt jede Authentifizierung fehl (401 mit `WWW-Authenticate: Bearer`).
- Gespeichert wird nur der SHA-256-Hash des Klartext-Tokens; ein
  Datenbank-Dump enthält keine verwendbaren Zugangsdaten. Der Klartext wird
  nur einmalig in der Erstellungsantwort ausgeliefert und nicht in Session,
  Log oder Cache abgelegt (Antwort mit `Cache-Control: no-store`).
- Widerruf (sofort wirksam) und Ersteller-Audit über die Tabelle; die
  letzte Nutzung je Token wird protokolliert.
- Erstellen und Widerrufen nur im Adminbereich mit Session- und
  CSRF-Schutz (`ROLE_ADMIN`).
- Brute-Force-Ratenlimiting ist bewusst nicht implementiert (Entropie des
  Tokens); Anmeldeversuche lassen sich über die Server-Logs (14 Tage
  rotierend) beobachten.
- Schreibzugriffe sind redaktionell beschränkt (Lösch-Tool nur für
  Aktivitäten, keine Konten- oder Abrechnungsdaten).

## Tests

`tests/Functional/McpEndpointTest.php` deckt die Authentifizierung (401
ohne, mit falschem oder mit widerrufenem Token), initialize/tools/list und
alle Lese- und Schreib-Tools ab; der Test-Token liegt dabei wie produktiv
in der `mcp_token`-Tabelle. `tests/Functional/AdminMcpTokenTest.php` prüft
die Verwaltungsoberfläche: Zugriffsschutz, CSRF-Pflicht, Erstellen
(Klartext einmalig), Widerruf und Zusammenspiel mit dem Endpunkt.
