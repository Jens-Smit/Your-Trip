# Wissensdatenbank – Setups für YourTrip

Verifizierte Setups und Konfigurationen für den Projekt-Stack. Alle Angaben
wurden in diesem Projekt (PHP 8.4.23, Symfony 7.4 LTS, CI via GitHub Actions)
tatsächlich ausgeführt bzw. aus der offiziellen Dokumentation (symfony.com,
ai.symfony.com, Packagist) abgeprüft.

| Bereich | Dokument | Kernpunkte |
|---|---|---|
| PHP 8.4 | [setup-php.md](setup-php.md) | Versionen, Extensions, statisches Binary, memory_limit, phpstan-turbo |
| Symfony 7.4 | [setup-symfony.md](setup-symfony.md) | Entities, Routing, phpunit.xml, Monolog, Profiler, Messenger, Runtime |
| Doctrine + PostgreSQL | [setup-doctrine-postgresql.md](setup-doctrine-postgresql.md) | DATABASE_URL, Migrationen, SQLite-Tests, PostGIS-Migration |
| Symfony AI Bundle | [setup-ai-bundle.md](setup-ai-bundle.md) | Pakete, ai.yaml, Agenten, JSON-Validierung, Tests ohne API-Key |
| Tailwind CSS | [setup-tailwind.md](setup-tailwind.md) | Tailwind v4 mit Symfony AssetMapper, Palette des Projekts |
| E2E-Tests | [setup-e2e.md](setup-e2e.md) | Playwright + Symfony, DB-Isolation, smoke-Skript |
| CI/CD | [setup-ci.md](setup-ci.md) | GitHub Actions Pipeline, PHP 8.4, composer.lock |
| Quality Gate | [setup-qualitaet.md](setup-qualitaet.md) | PHPStan Level 9, PHPUnit-Schichten, Coding-Standards |

## Schnellreferenz

```bash
composer install                                  # Abhängigkeiten
php bin/console doctrine:schema:update --force    # Dev-Schema
php vendor/bin/phpunit                            # 52 Tests (Unit + Funktional)
php vendor/bin/phpstan analyse --no-progress      # PHPStan Level 9
composer audit                                    # Security-Check
php -d variables_order=EGPCS -S 127.0.0.1:8000 -t public   # lokaler Server
```

## Verifizierte Versionen (Stand des Commits)

- PHP 8.4 (lokal getestet: 8.4.23 statisch, CI: 8.4 via shivammathur/setup-php)
- Symfony 7.4 LTS (`^7.4`), Doctrine ORM 3.x, Twig 3.x
- symfony/ai-bundle v1.0.0-BETA1 (+ symfony/ai-agent ^1.0, symfony/ai-open-ai-platform ^1.0)
- PHPUnit 11.5, PHPStan 2.x (Level 9)
- PHPUnit-Ergebnis: 52 Tests, 163 Assertions, 0 Fehler (lokal und in CI)
