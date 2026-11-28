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
# AI konfigurieren (optional – ohne Key nutzt die App den deterministischen Fallback):
# OPENAI_API_KEY=sk-... in .env.local
php bin/console server:run   # oder symfony serve
```

`doctrine:schema:update --force` darf nicht mehr für produktive Schemata
verwendet werden; Schemaänderungen laufen ausschließlich über Doctrine-Migrationen.

Ohne `OPENAI_API_KEY` erstellt `TripPlanningService` den Reiseentwurf über den
deterministischen Fallback-Generator; die Plausibilitätsprüfung läuft immer.

## Benutzerkonto

- E-Mail-Verifikation und Passwort-Reset laufen über einmalige, 60 Minuten
  gültige, gehashte Tokens (`symfony/mailer`, `MAILER_DSN`; in dev/test
  `null://`, es wird nichts versendet).
- Kontoübersicht `/account`: Datenexport als JSON, Kontolöschung mit
  Passwort-Bestätigung (löscht Reisen/Tage/Aktivitäten und anonymisiert die
  Akteur-E-Mails im Affiliate-Audit-Log).
- Login (10 Versuche / 30 Min.), Registrierung, Passwort-Reset und
  Konto-Verifizierung sind rate-limitiert.

## Inhalte (Destinationen & Orte)

- Admin-Bereich `/admin/content` (nur `ROLE_ADMIN`, CSRF): Inhalte anlegen,
  bearbeiten, veröffentlichen/deaktivieren inkl. Herkunft (Quelle, URL,
  Lizenz, letzter Import).
- Import: `php bin/console app:content:import <datei.json>` – idempotent,
  Provenance-Pflicht, neue Datensätze bleiben standardmäßig unveröffentlicht
  (Optionen: `--publish`, `--force`, `--dry-run`).
  Format: `fixtures/content/example-import.json` (nur Beispiel, nicht
  veröffentlichen). Echte Inhalte müssen aus einer geprüften, lizenzierten
  Quelle stammen.
- Admin-Zuweisung: `php bin/console app:user:promote <email>` (Bestätigung
  erforderlich; `--demote` entfernt ROLE_ADMIN).
- Bereinigung: `php bin/console app:planning-sessions:purge` (anonyme
  Sitzungen) und `php bin/console app:user-tokens:purge` (abgelaufene
  Account-Tokens) zeitgesteuert ausführen.

## Deployment prüfen

```bash
APP_ENV=prod APP_DEBUG=0 php bin/console app:deployment:check
```

Der Check blockiert (Exit-Code 1), wenn Produktionswerte fehlen oder unsicher
sind: APP_ENV/APP_DEBUG, APP_SECRET, DATABASE_URL, MESSENGER_TRANSPORT_DSN,
AFFILIATE_ENCRYPTION_KEY, MAILER_DSN, DEFAULT_URI, OPERATOR_EMAIL.

## Backup & Restore

- Backup (im Datenbank-Container, Cron/Timer durch Betreiber):
  `docker compose exec database sh /backup.sh` – schreibt gzip-te
  `pg_dump`-Backups nach `/backups` (Compose-Volume `database_backups`) und
  entfernt ältere als `BACKUP_RETENTION_DAYS` (Standard 14).
- Restore (zuerst an separater Umgebung testen!):
  `docker compose exec database sh /restore.sh /backups/<datei>.dump.gz`

## E2E-Tests (Playwright)

```bash
sh scripts/e2e.sh   # startet lokale Instanz (SQLite) und fuehrt e2e/specs aus
```

CI-Job `e2e.yml` läuft mit `continue-on-error`, bis der Browserlauf einmal
extern validiert wurde.

## Affiliate-System (Admin)

- Admin-Bereich: `/admin/affiliate` (nur `ROLE_ADMIN`) – Partnerkatalog,
  geführtes Onboarding (Registrierungscheckliste, verschlüsselte Credentials,
  Verbindungstest, Testlink, Aktivierung), Angebotsverwaltung, Klick-Statistik,
  Audit-Log.
- Registrierung/Vertragsannahme beim Partner erfolgt immer manuell durch den
  Betreiber; ein Partner wird erst mit Status `active` beworben, wenn ein
  Testlink erzeugt und bestätigt wurde.
- Technische und fachliche Partnerdokumentation: `docs/AFFILIATE_PARTNERS.md`.
- Produktion: `docker compose up -d` startet Datenbank, App (Apache, Healthcheck
  auf `/health`) und einen dauerhaften Messenger-Worker
  (`messenger:consume async`, sauber beendbar via `messenger:stop-workers`
  bzw. `--time-limit`; fehlgeschlagene Nachrichten landen im `failed`-Transport
  und sind über `messenger:failed:show` administrierbar).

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
  `MESSENGER_TRANSPORT_DSN`, `OPENAI_API_KEY`, `DEFAULT_URI` und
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
- Aufräumarbeiten zeitgesteuert ausführen:
  `php bin/console app:planning-sessions:purge` (empfohlen stündlich).
- Health-Checks: `GET /health` (Liveness) und `GET /health/ready` (Readiness,
  prüft die Datenbankverbindung).
- Docker-Image: `docker build -t yourtrip .` – Apache routet über
  `FallbackResource` auf `public/index.php`, nur `public/` ist erreichbar,
  `.env*`-Dateien werden nicht ins Image kopiert (`.dockerignore`).

## Dokumente

- [docs/knowledge-base/](docs/knowledge-base/README.md) – verifizierte Setups (PHP 8.4, Symfony 7.4, Symfony AI, PostgreSQL, Tailwind, E2E, CI, Quality Gate)
- [ARCHITECTURE.md](ARCHITECTURE.md) – Module und Architektur-Entscheidungen
- [DATABASE.md](DATABASE.md) – Datenmodell und Regeln
- [AI_ARCHITECTURE.md](AI_ARCHITECTURE.md) – Agenten, Prompts, Validierung
- [SECURITY.md](SECURITY.md) – Sicherheitsanforderungen
- [ROADMAP.md](ROADMAP.md) – Phasen und Prioritäten
- [AGENT_GUIDELINES.md](AGENT_GUIDELINES.md) – Regeln für Coding-Agenten
- [feature-status.md](feature-status.md) – Umsetzungsstatus
