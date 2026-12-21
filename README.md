# YourTrip Consumer

KI-gestützte Reiseplanung für Europa: Reiseziele entdecken, individualisierte
Reiseentwürfe generieren, Reisen speichern und bearbeiten. Basis ist der
[Produkt- und Entwicklungsplan](YourTrip_Consumer_Entwicklungsplan.md).

## Tech-Stack

- PHP 8.4, Symfony 7.4 LTS, Twig, Doctrine ORM 3
- Symfony AI Bundle (`symfony/ai-bundle`) mit OpenAI-Platform-Bridge
- Symfony Messenger (Generierung asynchron, `sync://` im Dev/Test)
- PHPUnit (Unit- und Funktionstests, SQLite in-memory)
- PHPStan Level 9, GitHub Actions CI

## Lokale Einrichtung

```bash
composer install
# PostgreSQL aufsetzen (.env: DATABASE_URL), dann Schema per Migration aufbauen:
php bin/console doctrine:migrations:migrate
# AI konfigurieren (Pflicht – ohne Key schlägt die Reiseplanung fehl, kein Fallback):
# MISTRAL_API_KEY=sk-... in .env.local
php bin/console server:run   # oder symfony serve
# CSS (Tailwind v4) neu bauen, nachdem Templates/Quell-CSS geändert wurden:
./scripts/build-css.sh   # benoetigt die Tailwind-Standalone-CLI (TAILWIND_CLI)
```

Inter und Manrope werden als variable Fonts mit OFL-Lizenz aus
`public/assets/fonts` selbst gehostet; es sind keine Google-Fonts-Requests
erforderlich.

`doctrine:schema:update --force` darf nicht mehr für produktive Schemata
verwendet werden; Schemaänderungen laufen ausschließlich über Doctrine-Migrationen.

KI ist Pflicht: Ohne `MISTRAL_API_KEY`, bei Provider-Ausfall oder erschöpftem
Tagesbudget schlägt die Planung explizit fehl (`TripGenerationUnavailableException`,
Session-Status `failed`) – ein deterministischer Fallback ist entfernt worden
(dokumentierte Migration, siehe `feature-status.md`). Die Plausibilitätsprüfung läuft immer.

## Automatischer Destination-Aufbau

- Europa-Import (Länder, Regionen, Städte) automatisch über GeoNames (CC BY 4.0):
  `php bin/console app:geo:import` – asynchron via Messenger, Batch je Land.
- Touristische Inhalte (POIs, Unterkünfte, Aktivitäten) werden bedarfsgesteuert
  über OpenStreetMap/Overpass (ODbL) nachgeladen; bei einem Overpass-Fehler
  übernimmt Photon als Fallback: `php bin/console app:destination:enrich <slug>`.
- Freitext-Ziele im Wizard und in der Destination-Suche werden on demand über
  GeoNames gefunden/angelegt; bei einem GeoNames-Fehler übernimmt Photon.
  Eine manuelle CSV-Pflege ist nicht erforderlich (Admin-CSV bleibt optional).
- Die Reiseplanung nutzt Orte und Aktivitäten als Datenbasis: Liegt für ein
  frisch angelegtes Ziel noch kein Inhalt vor, wartet die Planung mit
  wiederholten Versuchen (60/120/240 s) auf die Anreicherung und scheitert
  erst danach mit transparenter Meldung; der Status-Endpunkt
  (`/plan/{token}/status`) meldet den Zwischenstand.
- Ziele ohne verwertbaren Inhalt gelten nicht als frisch: Anreicherungsläufe
  ohne Ort oder Aktivität werden wiederholt (täglich
  `app:destinations:enrich-empty --limit=25` über den Scheduler). Dünn
  bestückte Ziele (unter `app.enrich.min_activities`, Default 3) erhalten
  zusätzlich KI-generierte Aktivitätsvorschläge (Agent `activity_seeder`,
  Env `AI_SEEDER_MODEL`, transparent als „KI-Vorschlag“ gekennzeichnet).
- Konfiguration: `GEONAMES_USERNAME`, `OVERPASS_ENDPOINT`, `PHOTON_BASE_URL`;
  Details, Lizenzen und Datenmodell: `docs/DESTINATIONS.md`.

## Affiliate-System (Admin)

- Admin-Bereich: `/admin/affiliate` (nur `ROLE_ADMIN`) – Partnerkatalog,
  geführtes Onboarding (Registrierungscheckliste, verschlüsselte Credentials,
  Verbindungstest, Testlink, Aktivierung), Angebotsverwaltung, Klick-Statistik,
  Audit-Log.
- Registrierung/Vertragsannahme beim Partner erfolgt immer manuell durch den
  Betreiber; ein Partner wird erst mit Status `active` beworben, wenn ein
  Testlink erzeugt und bestätigt wurde.
- Technische und fachliche Partnerdokumentation: `docs/AFFILIATE_PARTNERS.md`.
- Produktion: `docker compose up -d` startet Datenbank, App (nginx + PHP-FPM,
  Healthcheck auf `/health`), einen dauerhaften Messenger-Worker
  (`messenger:consume async`, sauber beendbar via `messenger:stop-workers`
  bzw. `--time-limit`; fehlgeschlagene Nachrichten landen im `failed`-Transport
  und sind über `messenger:failed:show` administrierbar) sowie einen
  Scheduler-Container (`docker/scheduler/scheduler.sh`): stündlich
  `app:planning-sessions:purge`, täglich `app:ai-usage:purge`,
  `app:affiliate:link-check --limit=50`, `app:billing:sync` und
  `app:destinations:enrich-empty --limit=25`.

## Admin-Logs und Admin-Freigabe

- `/admin/logs` ist nur für `ROLE_ADMIN` erreichbar und zeigt die letzten 200
  Zeilen der aktuellen Logdatei. Übliche Secret-Felder werden maskiert, HTML
  escaped und die Antwort mit `no-store` ausgeliefert. Logs können trotzdem
  operative oder personenbezogene Daten enthalten.
- Die Admin-Freigabe für den bestehenden Betreiber-Account
  `j.smit@hotmail.de` setzt der Deployment-Workflow
  (`.github/workflows/deploy.yml`) nach den Migrationen automatisch und
  idempotent. Der manuelle Weg bleibt als Fallback, etwa für weitere Konten:
  1. Unter `/register` ein Konto mit eigener E-Mail-Adresse und selbst
     gewähltem Passwort registrieren und die E-Mail-Adresse bestätigen.
  2. Auf dem VPS im Deployment-Verzeichnis ausführen:
     ```bash
     docker compose exec -T php php bin/console app:user:promote 'betreiber@example.com'
     ```
  3. Anmelden und über die Navigation „Logs“ den Admin-Logbereich öffnen.
- `app:user:promote` legt keinen Benutzer an und verarbeitet kein Passwort.
  Ohne vorhandenes Konto bricht der Befehl kontrolliert ab.

## Admin-MCP-Endpunkt (KI-Clients)

- Redaktioneller MCP-Server unter `/admin/mcp` (nur `POST`, JSON-RPC 2.0)
  für KI-Clients (z. B. Vibe/Mistral): Destinationen, Orte, Aktivitäten und
  Unterkünfte lesen und Texte überarbeiten, ohne den eigenen Mistral-API-Key
  der Anwendung zu nutzen.
- Tokens werden im Adminbereich verwaltet (`/admin/mcp-tokens`, nur
  `ROLE_ADMIN`, CSRF-geschützt; Muster wie bei der Blog-API):
  Erstellen mit einmalig angezeigtem Klartext, Widerrufen, Speicherung nur
  als SHA-256-Hash. Ohne aktiven Token bleibt der Endpunkt deaktiviert.
  Details und Tool-Liste: [docs/MCP.md](docs/MCP.md).

## Tests & Qualität

```bash
vendor/bin/phpunit                 # Unit + Funktionstests (SQLite in-memory)
vendor/bin/phpstan analyse         # PHPStan Level 9
composer audit                     # Security-Check
php bin/console doctrine:schema:validate   # Mapping prüfen
```

Die CI-Pipeline (GitHub Actions, PHP 8.4) führt Composer Audit, PHPStan Level 9,
PHPUnit sowie Migrationen und Schema-Validierung gegen eine leere
PostgreSQL-Datenbank aus.

## Produktionseinsatz / Deployment

- `APP_ENV=prod`, `APP_DEBUG=0` sowie `APP_SECRET`, `DATABASE_URL`,
  `MESSENGER_TRANSPORT_DSN`, `MISTRAL_API_KEY`, `DEFAULT_URI` und
  `AFFILIATE_ENCRYPTION_KEY` werden ausschließlich als Deployment-Umgebung
  injiziert – niemals in Git oder Image.
- `AFFILIATE_ENCRYPTION_KEY` (Base64 von 32 Zufallsbytes, z. B.
  `php -r "echo base64_encode(random_bytes(32));"`) verschlüsselt
  Affiliate-Zugangsdaten (AES-256-GCM). Fehlt der Schlüssel, schlägt das
  Speichern/Lesen von Partner-Credentials kontrolliert fehl (Fail-closed).
- `APP_SECRET` muss kryptografisch zufällig sein (z. B.
  `php -r "echo bin2hex(random_bytes(16));"`) und ist regelmäßig zu rotieren.
- Schemaaufbau und -änderungen ausschließlich über
  `php bin/console doctrine:migrations:migrate` (mit vorherigem Backup).
- Messenger-Worker produktiv betreiben: `php bin/console messenger:consume async`.
- Aufräumarbeiten und Billing-Sync laufen produktiv automatisch über den
  Scheduler-Container (compose-Service `scheduler`). Bei Betrieb ohne Docker
  sind `app:planning-sessions:purge` (stündlich), `app:ai-usage:purge`,
  `app:affiliate:link-check`, `app:billing:sync` und
  `app:destinations:enrich-empty` (täglich) per Cron
  einzuplanen.
- Health-Checks: `GET /health` (Liveness) und `GET /health/ready` (Readiness,
  prüft die Datenbankverbindung).
## Premium-Abrechnung (Mollie)

- Premium-Abo monatlich/jährlich über Mollie (`mollie/mollie-api-php`), Testmodus
  bis zur Livegang-Freigabe (`MOLLIE_TESTMODE=true`, PB-H-2 im Umsetzungsplan
  `docs/UMSETZUNGSPLAN_PREMIUM_BILLING.md`).
- Preise und Limits aus Env: `PREMIUM_PRICE_MONTHLY_CENTS` (399),
  `PREMIUM_PRICE_ANNUAL_CENTS` (3499), `PREMIUM_FREE_MAX_TRIPS` (3),
  `PREMIUM_DAILY_AI_GENERATIONS` (100).
- Webhook `POST /billing/webhook` (öffentlich, rate-limitiert; Zahlung wird
  ausschließlich über die Mollie-API verifiziert); Sicherheitsnetz:
  `app:billing:sync` läuft täglich über den Scheduler-Container
  (compose-Service `scheduler`).
- Belege als PDF mit Pflichtangaben (Paragraf 14 UStG); solange
  `BILLING_TAX_NUMBER`/`BILLING_OPERATOR_*` ungesetzt sind, enthält der Beleg
  einen sichtbaren Platzhalter und blockiert den produktiven Einsatz (PB-H-4).
- `MOLLIE_API_KEY` ist **optional** und wird nicht für Deployment oder
  Betrieb der Website benötigt: Ohne Key laufen App, Health-Checks und alle
  Nicht-Billing-Seiten (z. B. `/pricing`) normal; erst der Checkout bzw. der
  Mollie-Webhook schlägt kontrolliert fehl (`MOLLIE_API_KEY ist nicht
  gesetzt`, Fail-closed in `MollieSdkGateway`). Der Key kann jederzeit als
  GitHub Secret nachgereicht werden (PB-H-1), ohne erneutes Deployment.

## Deployment über GitHub Actions (einzelne Secrets)

`.github/workflows/deploy.yml` deployt den `main`-Stand per SSH auf den
Produktionshost (manueller Start, `workflow_dispatch`, GitHub Environment
`production`). Alle Werte kommen aus **einzelnen GitHub Secrets**:

| Secret | Verwendung |
|---|---|
| `SSH_HOST`, `SSH_PORT`, `SSH_USER`, `SSH_PRIVATE_KEY`, `DEPLOY_PATH` | SSH-Deploy |
| `APP_SECRET`, `DEFAULT_URI`, `TRUSTED_PROXIES` | App-Basis |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | `DATABASE_URL` (vom Workflow mit `rawurlencode` zusammengesetzt – Sonderzeichen im Passwort sind unkritisch) |
| `MAILER_HOST`, `MAILER_PORT`, `MAILER_USER`, `MAILER_PASSWORD`, `MAILER_FROM` | `MAILER_DSN` (ebenso URL-encoded zusammengesetzt) |
| `MISTRAL_API_KEY` | KI-Plattform Mistral |
| `GEONAMES_USERNAME` | GeoNames-Bulk-Import und primäre On-Demand-Suche; leer = GeoNames-Import deaktiviert, Einzel-Ortsauflösung läuft über den Photon-Fallback. Ein Bulkimport (Länder/Regionen/Städte) ist ohne GeoNames nicht möglich |
| `GEONAMES_MAX_REQUESTS_PER_HOUR` (optional) | Geteiltes GeoNames-Stundenbudget über alle Worker (Standard 900, Limit des kostenlosen Dienstes: 1.000 Credits/Stunde) |
| `PHOTON_BASE_URL` (optional) | Photon-Fallback für Ziel- und Tourismus-Suchen; Standard `https://photon.komoot.io` |
| `AFFILIATE_ENCRYPTION_KEY` | Credential-Verschlüsselung |
| `SENTRY_DSN` | GlitchTip-Fehlertracking (Pflicht in Produktion) |
| `MOLLIE_API_KEY` (optional) | Premium-Billing; ohne Key läuft Deploy und Website normal, nur Checkout/Webhook schlagen kontrolliert fehl |

Der Workflow erzeugt `.env` auf dem Host, baut die Container, nimmt vor
der Migration ein `pg_dump`-Backup, migriert und verifiziert mit
`app:deployment:check` plus `/health`-Smoke-Test. Secrets werden nie als
fertige DSN mit Sonderzeichen konfiguriert.

- Docker-Image: `docker build -t yourtrip .` – nginx routet über
  `try_files` auf `public/index.php`, nur `public/` ist erreichbar,
  `.env*`-Dateien werden nicht ins Image kopiert (`.dockerignore`).

## Release-Planung

- Verbindliche Vorgabe: [docs/IMPLEMENTIERUNGSAUFTRAG.md](docs/IMPLEMENTIERUNGSAUFTRAG.md)
- Arbeitsliste des Coding-Agenten: [docs/AI_AGENT_TASKPLAN.md](docs/AI_AGENT_TASKPLAN.md) (AP-1 bis AP-12)
- Manuelle Aufgaben des Betreibers (Partner-Anmeldung, Freigaben, Zugangsdaten, Geheimnisse, Livegang): [docs/FINAL_TASKS_HUMAN.md](docs/FINAL_TASKS_HUMAN.md)
- Arbeitsliste und Prüfstand: [docs/YourTrip_Release_Readiness_Audit.md](docs/YourTrip_Release_Readiness_Audit.md)

## Dokumente

- [docs/knowledge-base/](docs/knowledge-base/README.md) – verifizierte Setups (PHP 8.4, Symfony 7.4, Symfony AI, PostgreSQL, Tailwind, E2E, CI, Quality Gate)
- [docs/IMPLEMENTIERUNGSAUFTRAG.md](docs/IMPLEMENTIERUNGSAUFTRAG.md) – verbindlicher Implementierungsauftrag Release/Affiliate
- [docs/AI_AGENT_TASKPLAN.md](docs/AI_AGENT_TASKPLAN.md) – Aufgabenplan für Coding-Agenten
- [docs/FINAL_TASKS_HUMAN.md](docs/FINAL_TASKS_HUMAN.md) – finale Aufgaben des Betreibers
- [docs/AFFILIATE_PARTNERS.md](docs/AFFILIATE_PARTNERS.md) – Affiliate-Partnerdokumentation
- [docs/YourTrip_Release_Readiness_Audit.md](docs/YourTrip_Release_Readiness_Audit.md) – Release-Audit und Arbeitsliste
- [docs/MCP.md](docs/MCP.md) – Admin-MCP-Endpunkt für KI-Clients
- [ARCHITECTURE.md](ARCHITECTURE.md) – Module und Architektur-Entscheidungen
- [DATABASE.md](DATABASE.md) – Datenmodell und Regeln
- [AI_ARCHITECTURE.md](AI_ARCHITECTURE.md) – Agenten, Prompts, Validierung
- [SECURITY.md](SECURITY.md) – Sicherheitsanforderungen
- [ROADMAP.md](ROADMAP.md) – Phasen und Prioritäten
- [AGENT_GUIDELINES.md](AGENT_GUIDELINES.md) – Regeln für Coding-Agenten
- [feature-status.md](feature-status.md) – Umsetzungsstatus

