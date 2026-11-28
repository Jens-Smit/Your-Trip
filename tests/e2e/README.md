# E2E-Tests (Playwright, AP-9)

Automatisierte Browser-Tests für die Kernworkflows: Registrierung/Login,
Reise planen/speichern/bearbeiten und Affiliate-Klick-Sicherheit.

## Ausführen

```bash
cd tests/e2e
npm install
npx playwright install --with-deps chromium
npm test
```

Die Konfiguration startet die Anwendung selbst (`webServer` in
`playwright.config.ts`): PHP 8.4, `APP_ENV=dev`, synchroner Messenger,
eigene Test-Datenbank (`var/e2e.db`, per `E2E_DATABASE_URL` überschreibbar,
z. B. gegen PostgreSQL). Kein OpenAI-Schlüssel erforderlich – der
deterministische Fallback erzeugt einen gültigen Plan.

## Abdeckung

- `specs/auth.spec.ts`: Registrierung, Login, Logout, Konto-Link
- `specs/trip.spec.ts`: Anonyme Planung, Registrierung, Speichern, Übersicht
- `specs/affiliate.spec.ts`: Destination-Übersicht, Affiliate-Redirect nur
  für existierende Angebote (kein Open Redirect)

## Mobile Viewports

Das Projekt `mobile-chromium` prüft alle Abläufe zusätzlich auf einem
Pixel-7-Viewport.

## CI

Der Workflow `.github/workflows/ci.yml` enthält einen Job `e2e`, der diese
Suite gegen Chromium ausführt. JavaScript-Fehler auf der Seite failen über
`page.on('pageerror')` (in `specs/` pro Test ergänzbar).
