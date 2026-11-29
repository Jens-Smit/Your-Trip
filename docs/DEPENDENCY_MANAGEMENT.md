# Dependency-Management (AP-11, Audit P2.4)

## Status quo (automatisiert in CI)

- `composer audit` läuft in jedem CI-Lauf (Job `quality`); Advisories
  brechen den Build.
- PHPStan Level 9 und die vollständige PHPUnit-Suite laufen gegen jede
  Änderung; zusätzlich PostgreSQL-Integration und Playwright-E2E.
- Produktions-Deployment installiert ausschließlich aus dem fixierten
  `composer.lock` (`composer install --no-dev`); `composer update` ist
  ein bewusster, reviewed Schritt – nie Teil des Deployments.

## Update-Strategie

- **Monatlich:** `composer outdated --direct` prüfen; Minor/Patch-Updates
  der stabilen Abhängigkeiten in einem eigenen Branch mit vollständiger
  Test-Suite einspielen (PHPUnit, PHPStan, E2E) und als PR mergen.
- **Sofort:** Sicherheitsadvisories mit bekannter Exploitierbarkeit oder
  CI-Fehler von `composer audit` – außerhalb des Monatsrhythmus.
- **Beta-Abhängigkeiten (`symfony/ai-*`):** siehe
  [AI_ARCHITECTURE.md](../AI_ARCHITECTURE.md) – Beta-Releases nur mit
  voller Verifikation, Ports in `src/AI/` kapseln Anpassungen.
- **PHP-Version:** PHP 8.4 (CI-Matrix deckt nur 8.4 ab); Sprünge nur mit
  voller Suite und einem separaten PR.
- **npm (nur E2E, keine Laufzeit-Abhängigkeit):** `tests/e2e/package.json`
  mit Playwright; Updates analogComposer-Strategie, da kein Produktionscode.

## Rollback

Lockfile ist versioniert: bei regressionsbedingtem Aufschalten genügt
`git revert` des Update-Commits und ein erneutes Deployment aus dem
vorherigen `composer.lock`.
