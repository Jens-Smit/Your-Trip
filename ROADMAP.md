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

1. Doctrine-Migrationen erledigt (CI migriert leere PostgreSQL-DB, inkl.
   `messenger_messages`); Bestandsmigration-Test und Restore-Test für
   Produktionsbackups dokumentieren (AP-2; Restore-Echtest: Betreiber, H-5)
2. Messenger-Restpunkte: Retry-Strategie bewusst konfigurieren,
   Idempotenz-/Doppelzustellungstest, Queue-Überwachung,
   Worker-Deployment-Automatisierung (AP-11); Retention-Job für anonyme
   Sessions ist umgesetzt (`app:planning-sessions:purge`)
3. Kartenansicht (MapLibre) und Favoriten
4. Rate Limiting für Login und Registrierung (AP-5),
   Cookie-/Consent-Management
5. Admin-Bereich erweitern (Destinationen/Places redaktionell pflegen); Affiliate-Bereich ist umgesetzt
6. KI-Nutzungs-/Kosten-Erfassung je Generierung (AP-3),
   Analytics-Metriken (Plan 15)
7. Tailwind-Build statt manuellem CSS, Stimulus-Controller (Plan 7.3)
8. PostGIS für räumliche Suchen (Migration der Koordinatenspalten)
9. E2E-Tests der kritischen Workflows aufbauen (AP-9; Plan 16.3)
10. Affiliate: Dublettenprüfung, Reisezeitraum/Saison-Feld, Link-Health-Check
    sowie weitere Adapter nach manueller Verifikation (Booking.com/CJ,
    GetYourGuide, Expedia Creator), Conversion-Import nur mit offiziellem
    Report-Zugang, Angebotsimporte aus freigegebenen Feeds (AP-8, H-2/H-7)

Nicht-Ziele für Release 1 bleiben wie im Plan (Abschnitt 2.3).
