# CI/CD Setup (GitHub Actions, verifiziert)

Pipeline: `.github/workflows/ci.yml` – vollständig grün gelaufen (PHP 8.4).

```yaml
name: CI
on:
  push: { branches: ['**'] }
  pull_request:

jobs:
  quality:
    name: Tests, PHPStan Level 9, Security (PHP 8.4)
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.4'
          extensions: ctype, iconv, pdo_sqlite, sqlite3
          coverage: none
      - run: composer install --no-progress --prefer-dist --optimize-autoloader
      - run: composer audit
      - run: vendor/bin/phpstan analyse --no-progress
      - run: vendor/bin/phpunit
```

## Erweiterte Pipeline laut Plan (17.1, später)

Frontend-Assets bauen (`tailwind:build`) → Docker-Image bauen → Scans →
Registry-Push → Deployment → Migrationen → Smoke-Tests.

## Wichtige Details (verifiziert)

- `composer.lock` wird committet → reproduzierbare Builds; die CI lief mit
  Lock-File (`Lock file operations`) und ohne (`Updating dependencies`).
- `composer audit` nach dem Install; kein aktuelles Advisory im Set.
- Ohne `KERNEL_CLASS` in phpunit.xml.dist schlagen alle Funktionstests fehl.
- Tests laufen ohne PostgreSQL-Service (dateibasierte SQLite), prod bleibt
  PostgreSQL – dadurch ist die Pipeline schnell und ohne Services.

## Deployment (Dockerfile vorhanden)

```bash
docker build -t your-trip .
# APP_ENV=prod, DATABASE_URL auf PostgreSQL, SECRET setzen,
# doctrine:migration:migrate vor dem Traffic-Shift
```
