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
  `MESSENGER_TRANSPORT_DSN`, `OPENAI_API_KEY` und `DEFAULT_URI` werden
  ausschließlich als Deployment-Umgebung injiziert – niemals in Git oder Image.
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
