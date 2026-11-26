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
# PostgreSQL aufsetzen (.env: DATABASE_URL), dann Schema erstellen:
php bin/console doctrine:schema:update --force
# AI konfigurieren (optional – ohne Key nutzt die App den deterministischen Fallback):
# OPENAI_API_KEY=sk-... in .env.local
php bin/console server:run   # oder symfony serve
```

Ohne `OPENAI_API_KEY` erstellt `TripPlanningService` den Reiseentwurf über den
deterministischen Fallback-Generator; die Plausibilitätsprüfung läuft immer.

## Tests & Qualität

```bash
vendor/bin/phpunit                 # Unit + Funktionstests (SQLite in-memory)
vendor/bin/phpstan analyse         # PHPStan Level 9
composer audit                     # Security-Check
```

Die CI-Pipeline (GitHub Actions, PHP 8.4) führt Composer Audit, PHPStan Level 9
und PHPUnit automatisch aus.

## Dokumente

- [docs/knowledge-base/](docs/knowledge-base/README.md) – verifizierte Setups (PHP 8.4, Symfony 7.4, Symfony AI, PostgreSQL, Tailwind, E2E, CI, Quality Gate)
- [ARCHITECTURE.md](ARCHITECTURE.md) – Module und Architektur-Entscheidungen
- [DATABASE.md](DATABASE.md) – Datenmodell und Regeln
- [AI_ARCHITECTURE.md](AI_ARCHITECTURE.md) – Agenten, Prompts, Validierung
- [SECURITY.md](SECURITY.md) – Sicherheitsanforderungen
- [ROADMAP.md](ROADMAP.md) – Phasen und Prioritäten
- [AGENT_GUIDELINES.md](AGENT_GUIDELINES.md) – Regeln für Coding-Agenten
- [feature-status.md](feature-status.md) – Umsetzungsstatus
