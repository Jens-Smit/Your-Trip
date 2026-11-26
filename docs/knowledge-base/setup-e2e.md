# E2E-Test Setup (Playwright + Symfony)

## Test-Pyramide des Projekts (verifiziert)

1. **Unit-Tests** (PHPUnit, keine Kernel-Boots): Validierung, KI-JSON-Mapping,
   Haversine, Affiliate-Redirect-Sicherheit
2. **Funktionstests** (`WebTestCase`, dateibasierte SQLite, sync-Messenger):
   komplette HTTP-Flows inkl. Rechteprüfung – aktuell 52 Tests grün
3. **E2E-Tests** (Playwright, geplant): echte Browser-Flows gegen einen
   laufenden Server mit echter DB (PostgreSQL), inkl. KI-Mock

## Playwright Setup (exakter Weg)

```bash
npm init -y && npm install -D @playwright/test
npx playwright install --with-deps chromium
```

```js
// playwright.config.js
const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
    testDir: './e2e',
    use: {
        baseURL: process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000',
        trace: 'retain-on-failure',
    },
    webServer: {
        command: 'php -d variables_order=EGPCS -S 127.0.0.1:8000 -t public',
        url: 'http://127.0.0.1:8000/legal',
        reuseExistingServer: !process.env.CI,
        env: {
            APP_ENV: 'e2e',
            APP_DEBUG: '0',
            DATABASE_URL: 'postgresql://db_user:db_password@127.0.0.1:5432/your_trip_e2e?serverVersion=16',
            MESSENGER_TRANSPORT_DSN: 'sync://',
        },
    },
});
```

Wichtig: `variables_order=EGPCS`, damit die ENV-Variablen das `.env`
überschreiben (gleiche Falle wie beim manuellen Serverstart).

## DB-Isolation pro Testrun

```bash
# Reset + Migrationen + Fixtures vor dem Run
php bin/console doctrine:database:drop --force --if-exists
php bin/console doctrine:database:create
php bin/console doctrine:migration:migrate --no-interaction
php bin/console app:e2e-seed   # eigener Seed-Command (Destination, Places, Partner)
```

## Beispiel-Flow (kritischer Workflow „Anonym planen → speichern“, Plan 16.3)

```js
const { test, expect } = require('@playwright/test');

test('anonyme Reiseplanung und Speichern nach Registrierung', async ({ page }) => {
    await page.goto('/plan/new');
    await page.selectOption('[name="trip_planning_request[destinationSlug]"]', 'lissabon');
    await page.fill('[name="trip_planning_request[startDate]"]', '2026-06-01');
    await page.fill('[name="trip_planning_request[endDate]"]', '2026-06-04');
    await page.click('text=Reise planen');

    await expect(page.locator('.day h3')).toContainText('Tag 1');
    await expect(page.locator('.affiliate-note')).toBeVisible(); // Affiliate-Transparenz

    await page.click('text=Registrieren');
    await page.fill('[name="registration_form[email]"]', `e2e-${Date.now()}@example.com`);
    await page.fill('[name="registration_form[plainPassword][first]"]', 'SuperSicheresPasswort123');
    await page.fill('[name="registration_form[plainPassword][second]"]', 'SuperSicheresPasswort123');
    await page.click('text=Konto erstellen');
    await expect(page).toHaveURL(/login/);
});
```

## KI in E2E-Tests

Wie bei den Funktionstests: In der E2E-Umgebung die Ports
`App\AI\TripPlannerAgentInterface`/`App\AI\CompanionAgentInterface` auf
Test-Fakes umschalten (eigenes `config/packages/e2e/services.yaml`) →
deterministisch, ohne API-Key und Netzwerk. Echte Provider-Integrationen
werden separat als beschriftete Smoke-Tests gefahren.

## Abgedeckte E2E-Workflows (Plan 16.3)

1. Anonymer Nutzer erstellt Reiseentwurf ✓ (funktional getestet, E2E geplant)
2. Registrierung + Speichern ✓ (funktional getestet)
3. Reisetag bearbeiten ✓ (funktional getestet)
4. Fremde Reise aufrufen → 403 ✓ (funktional getestet)
5. Affiliate-Redirect + Kennzeichnung ✓ (funktional getestet)
6. Kartenansicht/Companion-Änderungsbestätigung – folgt mit Feature
