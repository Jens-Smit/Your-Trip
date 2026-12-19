# Architektur

Modularer Symfony-Monolith (siehe Entwicklungsplan Abschnitt 7).
Verbindliche Vorgabe für Release-Finalisierung und Affiliate-Ausbau:
`docs/IMPLEMENTIERUNGSAUFTRAG.md` (Arbeitslisten: `docs/AI_AGENT_TASKPLAN.md`,
`docs/FINAL_TASKS_HUMAN.md`).

## Module

| Modul | Ordner | Aufgabe |
|---|---|---|
| Discovery | `src/Entity/Destination`, `Place`, `Controller/DestinationController`, `PlaceController` | Reiseziele und Orte |
| Planung | `src/Dto/TripPlanningRequest`, `src/Service/Planning`, `src/Handler/GenerateTripHandler`, `Controller/PlanController` | Wizard, Session, KI-Generierung |
| Trip Management | `src/Entity/Trip*`, `Controller/TripController`, `Security/TripVoter` | Reisen speichern, bearbeiten, schützen |
| Affiliate | `src/Entity/Affiliate*`, `src/Affiliate/*`, `Service/Affiliate/AffiliateRedirectResolver`, `Controller/AffiliateController`, `Controller/Admin/AffiliateAdminController` | Partner-Onboarding, Adapter, Linkgenerierung, Angebote, kontrollierter Redirect, Klicktracking |
| Companion | `AI/CompanionAgentInterface`, `Controller/CompanionController` | Kontextbezogener KI-Assistent |
| Security | `src/Entity/User`, `Controller/SecurityController`, `RegistrationController` | Registrierung, Login |
| Betrieb | `src/Logging`, `Controller/Admin/LogController`, `Command/PromoteUserCommand` | Admin-Logansicht mit Maskierung und manueller Admin-Freigabe bestehender Konten |

## Zentrale Abläufe

1. Wizard (`/plan/new`, Login Pflicht via `access_control`) validiert die Eingaben (`TripPlanningRequest` + Validator-Constraints).
2. `PlanController` erzeugt eine `TripPlanningSession` (mit Besitzer-Verweis auf den angemeldeten Nutzer) und dispatcht `GenerateTripMessage`; Ergebnis-/Status-/Save-Endpunkte prüfen die Besitzerschaft (`isOwnedBy`), fremde Tokens liefern 404.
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

## Affiliate-Architektur (Adapter-Design)

- **Partnerkatalog:** `config/packages/affiliate.yaml` (`app.affiliate.catalog`) definiert Kandidaten mit offizieller Registrierungsseite, Checkliste, Credential-Feldern und Link-Modi (`src/Affiliate/Catalog/`).
- **Status-Lifecycle:** `App\Affiliate\PartnerStatus` (not_started … active/paused/rejected/error) mit validierten Übergängen und Audit-Log (`AffiliateAuditLog`). Aktivierung nur nach erzeugtem und bestätigtem Testlink (`PartnerStatusService`).
- **Adapter-Ports:** `src/Affiliate/Contract/` (`AffiliateProviderInterface`, `AffiliateLinkBuilderInterface`, `AffiliateNetworkAdapterInterface`, `AffiliateConnectionTesterInterface`, `AffiliateOfferImporterInterface`, `AffiliateConversionImporterInterface`). Adapter sind über den Tag `app.affiliate.adapter` registriert; aktuell implementiert: Travelpayouts (offizielle Links-API, verifiziert). Manueller Modus als Fallback, generischer Template-Builder vorhanden.
- **Linkgenerierung:** `AffiliateLinkGenerator` (deterministisch, idempotent) mit `AffiliateUrlGuard` (HTTPS, Host-Allowlist, CRLF-Schutz, IDN-Normalisierung). Getrennte Speicherung von kanonischer Ziel-URL und generiertem Affiliate-Link (Typ + Builder-Version).
- **Credentials:** `SecretCipher` (AES-256-GCM, Schlüssel aus `AFFILIATE_ENCRYPTION_KEY`, außerhalb der DB) + `CredentialVault` (Maskierung, Fail-closed).
- **Redirect/Tracking:** `/out/affiliate/{id}` prüft Partner-Status (aktiv, nicht pausiert, nicht abgelaufen), bevorzugt den verifizierten Affiliate-Link, loggt Klicks datensparsam (keine IP/Referrer) und ist rate-limitiert.
- **Admin:** `/admin/affiliate` (Partnerübersicht, Onboarding-Assistent, Credentials, Verbindungstest, Testlink, Aktivierung, Angebotsverwaltung, Audit-Log); `ROLE_ADMIN` + CSRF.
- **Offene Ausbaustufen:** Dublettenprüfung, Reisezeitraum/Saison-Feld, Link-Health-Check, Feed-Import und Conversion-Import sowie weitere Adapter sind in `docs/AI_AGENT_TASKPLAN.md` (AP-8) geplant; Feed-/Conversion-Import und neue Adapter erst nach Klärung der Nutzungsbedingungen und manueller Verifikation der Linkwerkzeuge durch den Betreiber (`docs/FINAL_TASKS_HUMAN.md`).

## Entscheidungen

- Messenger: Dev/Test `sync://` (sofortige Verarbeitung), Prod `MESSENGER_TRANSPORT_DSN` (Doctrine-Transport).
- Tests nutzen SQLite in-memory (Schema via `SchemaTool`), damit CI ohne PostgreSQL auskommt.
- Geokoordinaten als Float-Spalten; PostGIS ist für räumliche Abfragen vorgesehen (siehe ROADMAP).
- Fallback-Generatoren garantieren, dass die Planung ohne KI-Key nutzbar bleibt.
