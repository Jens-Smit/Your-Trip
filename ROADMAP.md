# Roadmap

## Umgesetzt (dieser Stand)

- Phase 0: Symfony 7.4/PHP 8.4-Gerüst, CI (PHP 8.4, Composer-Audit, PHPStan 9, PHPUnit)
- Phase 1: Layout im Farbkonzept des Plans (Assets/CSS), Basis-Templates
- Phase 2: Registrierung, Login, Logout, TripVoter
- Phase 3: Destinationen, Places, Detailseiten, Landingpage
- Phase 4/5: Symfony AI (OpenAI-Plattform, Agent `trip_planner`), Wizard,
  Messenger-Generierung, deterministische Validierung, Fallback, Vorschau
- Phase 6: Reisen speichern, Tagesplanung bearbeiten (Aktivitäten hinzufügen/entfernen)
- Phase 7 (Kern): Affiliate-Partner/-Angebote, kontrollierter Redirect mit
  Host-Allowlist, Klick-Tracking – erweitert um Partner-Onboarding-Lifecycle,
  Adapterarchitektur (Travelpayouts implementiert), verschlüsselte Credentials,
  automatische/manuelle Linkgenerierung, Admin-Bereich und Audit-Log
  (`docs/AFFILIATE_PARTNERS.md`)
- Phase 8 (Kern): Travel Companion (kontextbezogener Agent, ändert keine Pläne)

## Nächste Schritte

1. Doctrine-Migrationen erledigt (CI migriert leere PostgreSQL-DB, inkl.
   `messenger_messages`); Restore-Test für Produktionsbackups dokumentieren
2. Messenger-Worker in Produktion (Compose-Service vorhanden), Retention-Job für anonyme Sessions
3. Kartenansicht (MapLibre) und Favoriten
4. Rate Limiting (Login, KI-Endpunkte), Cookie-/Consent-Management
5. ~~Admin-Bereich~~ umgesetzt (Affiliate + Destinationen/Places); RESTliche Pflege-Aufgaben: echte Inhalte importieren/pruefen
6. KI-Kosten-Logging (`token_usage`), Analytics-Metriken (Plan 15)
7. Tailwind-Build statt manuellem CSS, Stimulus-Controller (Plan 7.3)
8. PostGIS für räumliche Suchen (Migration der Koordinatenspalten)
9. ~~E2E-Tests~~ aufgesetzt (Playwright, `e2e/`); erster Browserlauf auf CI validieren
10. Affiliate: weitere Adapter nach manueller Verifikation (Booking.com/CJ,
    GetYourGuide, Expedia Creator), Conversion-Import nur mit offiziellem
    Report-Zugang, Angebotsimporte aus freigegebenen Feeds

Nicht-Ziele für Release 1 bleiben wie im Plan (Abschnitt 2.3).
