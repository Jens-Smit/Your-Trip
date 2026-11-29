# Roadmap

Verbindliche Grundlage für Release-Finalisierung und Affiliate-Ausbau ist der [Implementierungsauftrag](docs/IMPLEMENTIERUNGSAUFTRAG.md). Die priorisierte Arbeitsliste des Coding-Agenten liegt in [docs/AI_AGENT_TASKPLAN.md](docs/AI_AGENT_TASKPLAN.md) (AP-1 bis AP-12), die manuellen Aufgaben des Betreibers in [docs/FINAL_TASKS_HUMAN.md](docs/FINAL_TASKS_HUMAN.md). Der aktuelle Arbeits- und Prüfstand liegt im [Release-Readiness-Audit](docs/YourTrip_Release_Readiness_Audit.md).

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

1. Betreiber-Entscheidungen offen: Monitoring (GlitchTip self-hosted vs.
   SaaS, `docs/MONITORING.md`), Affiliate-Feed-/Conversion-Import nach
   Freigabe (H-2/H-7), weitere Adapter nach manueller Verifikation,
   Restore-Echtest (H-5), rechtliche Endprüfung (H-3)
2. Kartenansicht (MapLibre) und Favoriten
3. Cookie-/Consent-Management
4. Tailwind-Build statt manuellem CSS, Stimulus-Controller (Plan 7.3;
   bewusst P2, eigener PR mit visuellem Review)
5. PostGIS für räumliche Suchen (Migration der Koordinatenspalten)

Erledigt seit dem letzten Stand: Bestandsmigration-Test und
Rollback-Strategie (AP-2), KI-Nutzungslimits mit transparenter
Fallback-Kennzeichnung (AP-3), Evaluierungs-Regressionstests (AP-4),
Session-Limit (AP-5), Retention/Prompt-Datenminimierung (AP-7),
E2E-Asset-/JS-Fehlerprüfung (AP-9), Fixtures und redaktioneller
Admin-Bereich (AP-10), Messenger-Retry/Idempotenz/Queue-Statistik, SEO,
Accessibility-Basics, Metriken und Dependency-Management (AP-11).

Nicht-Ziele für Release 1 bleiben wie im Plan (Abschnitt 2.3).
