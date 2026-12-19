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
`playwright.config.ts`): PHP 8.4, synchroner Messenger. Die Umgebung
(DB, Secrets) kommt aus einer `.env.local` (die CI schreibt sie vor dem
Lauf, siehe Job `e2e` in `.github/workflows/ci.yml`), lokal genügt
`cp .env .env.local` plus eigener `DATABASE_URL`. Der Lauf nutzt das
Test-Env (`APP_ENV=test`): kein KI-Schlüssel erforderlich, ein
`CannedTripPlannerAgent` liefert feste, valide KI-Antworten (KI-Pflicht,
kein Fallback mehr).

## Abdeckung

- `specs/auth.spec.ts`: Registrierung, Login, Logout, User-Dropdown (Konto-Link)
- `specs/trip.spec.ts`: Planung mit Konto (Registrierung/Login Pflicht), Entwurf-Ansicht; anonymer Zugriff auf `/plan/new` wird zum Login weitergeleitet
- `specs/affiliate.spec.ts`: Destination-Übersicht, Affiliate-Redirect nur
  für existierende Angebote (kein Open Redirect)

## Mobile Viewports

Das Projekt `mobile-chromium` prüft alle Abläufe zusätzlich auf einem
Pixel-7-Viewport.

## CI

Der Workflow `.github/workflows/ci.yml` enthält einen Job `e2e`, der diese
Suite gegen Chromium ausführt. JavaScript-Fehler auf der Seite failen über
`page.on('pageerror')` (in `specs/` pro Test ergänzbar).
