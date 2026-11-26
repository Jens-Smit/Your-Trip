# Architektur

Modularer Symfony-Monolith (siehe Entwicklungsplan Abschnitt 7).

## Module

| Modul | Ordner | Aufgabe |
|---|---|---|
| Discovery | `src/Entity/Destination`, `Place`, `Controller/DestinationController`, `PlaceController` | Reiseziele und Orte |
| Planung | `src/Dto/TripPlanningRequest`, `src/Service/Planning`, `src/Handler/GenerateTripHandler`, `Controller/PlanController` | Wizard, Session, KI-Generierung |
| Trip Management | `src/Entity/Trip*`, `Controller/TripController`, `Security/TripVoter` | Reisen speichern, bearbeiten, schützen |
| Affiliate | `src/Entity/Affiliate*`, `Service/Affiliate/AffiliateRedirectResolver`, `Controller/AffiliateController` | Partner, Angebote, kontrollierter Redirect |
| Companion | `AI/CompanionAgentInterface`, `Controller/CompanionController` | Kontextbezogener KI-Assistent |
| Security | `src/Entity/User`, `Controller/SecurityController`, `RegistrationController` | Registrierung, Login |

## Zentrale Abläufe

1. Wizard (`/plan/new`) validiert die Eingaben (`TripPlanningRequest` + Validator-Constraints).
2. `PlanController` erzeugt eine `TripPlanningSession` und dispatcht `GenerateTripMessage`.
3. `GenerateTripHandler` ruft `TripPlanningService` auf: primär der AI-Agent
   (`ai.agent.trip_planner`), bei Ausfall der deterministische Fallback.
4. `TripDraftValidator` prüft Plausibilität (Tagesrhythmus, Überlappungen,
   Reisezeiten via Haversine-Distanz). Warnungen werden transparent gespeichert.
5. `TripDraftPersister` persistiert `Trip`/`TripDay`/`TripActivity`.
6. Der Nutzer prüft den Entwurf (`/plan/{token}`), erst nach Bestätigung
   wird die Reise dem Konto zugeordnet (`/plan/{token}/save`).

## AI-Integration (Symfony AI Bundle, offizielle Doku)

- Konfiguration in `config/packages/ai.yaml`: `ai.platform.openai`,
  `ai.agent.trip_planner`, `ai.agent.companion`.
- Adapter-Ports in `src/AI` kapseln `AgentInterface`; die App hängt nicht direkt
  an den KI-Klassen (testbar ohne API-Key).
- Agent-Prompts verbieten erfundene Verfügbarkeits-/Preisdaten; die Ausgabe ist
  strenges JSON und wird strukturell validiert (Abschnitt 8.5 des Plans).

## Entscheidungen

- Messenger: Dev/Test `sync://` (sofortige Verarbeitung), Prod `MESSENGER_TRANSPORT_DSN` (Doctrine-Transport).
- Tests nutzen SQLite in-memory (Schema via `SchemaTool`), damit CI ohne PostgreSQL auskommt.
- Geokoordinaten als Float-Spalten; PostGIS ist für räumliche Abfragen vorgesehen (siehe ROADMAP).
- Fallback-Generatoren garantieren, dass die Planung ohne KI-Key nutzbar bleibt.
