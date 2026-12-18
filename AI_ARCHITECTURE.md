# KI-Architektur

Basis: Symfony AI Bundle (`composer require symfony/ai-bundle`) gemäß
offizieller Dokumentation (ai.symfony.com / symfony.com/doc/current/ai.html).

## Agenten (`config/packages/ai.yaml`)

| Agent | Service | Zweck | Modell |
|---|---|---|---|
| `trip_planner` | `ai.agent.trip_planner` | Reiseentwurf als striktes JSON | `%env(AI_PLANNER_MODEL)%` |
| `companion` | `ai.agent.companion` | Fragen zum gespeicherten Reiseplan | `%env(AI_COMPANION_MODEL)%` |

Beide nutzen die Plattform `ai.platform.openai` (`OPENAI_API_KEY`).

## Ports & Adapter

- `App\AI\TripPlannerAgentInterface` / `AiTripPlannerAgent`
- `App\AI\CompanionAgentInterface` / `AiCompanionAgent`

Die Adapter kapseln `AgentInterface` (`MessageBag`/`Message::ofUser`, `call()->getContent()`).
Die Domänen-Logik hängt nur an den Ports – Unit-Tests brauchen keinen API-Key.

## Generierungs-Pipeline

1. `TripPlanningService` fragt den AI-Agenten (Prompt inkl. aller bekannten Places).
2. Antwort muss striktes JSON sein (Prompt definiert das Schema); Markdown-Fences werden toleriert.
3. `AiTripDraftGenerator` mappt/validiert die Struktur (fehlende Tage/invalide Aktivitäten → `InvalidTripDraftException`).
4. KI-Pflicht: Bei jedem Fehler wirft `TripPlanningService` eine
   `TripGenerationUnavailableException`, die Session schlägt fehl (Status
   `failed`) – ein deterministischer Fallback existiert nicht mehr.
5. `TripDraftValidator` prüft Plausibilität: Tagesrhythmus (06:00–23:30),
   Überlappungen, Aktivitäten pro Tag, Reisezeiten über Haversine-Distanz
   (max. 150 km/h als Plausibilitätsgrenze).
6. Warnungen werden an der Session gespeichert und im UI angezeigt (Transparenz-Prinzip).

## Qualitätsregeln (Entwicklungsplan 8.5/8.6)

- Keine erfundenen Öffnungszeiten, Preise oder Verfügbarkeiten; unsichere Werte sind Schätzwerte.
- Budgetüberschreitungen werden transparent angezeigt.
- Tests decken alle Fehlerpfade ab: invalides JSON, fehlende Tage, unvollständige
  Aktivitäten, Agent-Ausfall, unplausible Reisezeiten.
- Evaluierungsfälle (Familienreise, Regen-Alternativen, kleines Budget) sind als
  Test-Set in der ROADMAP zur Ausweitung hinterlegt.

## Kosten-Nachvollziehbarkeit

Token-Usage des Agenten kann über `$agent->call()->getMetadata()->get('token_usage')`
ausgelesen werden (siehe offizielle Doku); Erfassung und Persistenz je Generierung (Modell, Laufzeit, `token_usage`, Fallback-Nutzung, Kosten) ist als AP-3 im AI-Agent-Aufgabenplan (`docs/AI_AGENT_TASKPLAN.md`) geplant.

"## KI-Plattform: Mistral (Abschnitt 10.7 des Gesamtkonzepts)

Umgestellt von der OpenAI- auf die Mistral-Plattform
(`symfony/ai-mistral-platform`, offizielles Paket; `symfony/ai-open-ai-platform`
entfernt). Die Ports/Adapter in `src/AI` bleiben unveraendert (Agenten werden
per Service-ID `ai.platform.mistral` referenziert):

| Agent | Modell (Default) | Verwendung |
|---|---|---|
| `trip_planner` | `mistral-medium-latest` (`AI_PLANNER_MODEL`) | vollstaendige Reiseplanungen, striktes JSON |
| `companion` | `mistral-small-latest` (`AI_COMPANION_MODEL`) | Travel Companion, kostensensible Dialoge |

Secrets: `MISTRAL_API_KEY` (ersetzt `OPENAI_API_KEY`); ohne Key schlaegt die
Planung explizit fehl (KI-Pflicht, kein deterministischer Fallback mehr).
Nutzungserfassung speichert Provider `mistral`.

## Nutzungslimits und Kostendeckelung (AP-3)

- Pro IP und Tag werden höchstens 10 KI-Generierungen erlaubt
  (`PlanController`, Bucket `ai_generation.<ip>`); darüber hinaus schlägt die
  Planung fehl (Session-Status `failed`, transparente Meldung) – KI-Pflicht.
- `AiUsageGuard` begrenzt zusätzlich ein globales Tagesbudget
  (`AI_DAILY_TOKEN_BUDGET`, Standard 500000 Token, cache-basiert). Bei
  Erschöpfung schlägt die Planung fehl, bis das Budget-Fenster zurücksetzt.
- Wiederholungen: pro Anfrage genau ein Anbieteraufruf (keine automatischen
  Wiederholungen); Fehler → `TripGenerationUnavailableException` + Eintrag in
  `AiGenerationUsage` (Status `error`).
- KI-Ergebnisse sind in der UI als KI-erzeugt gekennzeichnet
  (`trip_planning_session.used_ai`, Badge im Ergebnis-Template).
- Fehlerlogs enthalten keine API-Schlüssel; Regressionstests für
  fehlerhaftes JSON, Timeouts und Provider-Ausfall:
  `tests/Unit/TripPlanningServiceTest.php`.

## Datenminimierung der Prompts (AP-7)

Der Prompt an den externen Anbieter (`AiTripDraftGenerator::buildPrompt`)
enthält ausschließlich: Destination (Name, Land), Reisedauer, Anzahl
Erwachsene/Kinder, Interessen, Mobilität, Budget (Betrag + Währung),
freitextliche Notizen (vom Nutzer aktiv eingegeben) sowie die katalogisierten
Places (Slug, Name, Kategorie, Koordinaten, Dauer, Preislevel). Enthalten
sind KEINE: Namen, E-Mail-Adressen, Konto- oder Session-IDs, IP-Adressen,
gespeicherte Reisen oder andere personenbezogenen Daten. Der Companion
erhält den Tagesplan-Kontext ohne Nutzeridentität.

## Beta-Abhängigkeiten und Upgrade-Strategie (AP-3)

`symfony/ai-*` (Version 1.0-beta) ist im Lockfile fixiert
(`minimum-stability: beta`, `prefer-stable: true`).

- Risiko: API-Änderungen der Beta; Nutzung ist auf die Ports
  `TripPlannerAgentInterface`/`CompanionAgentInterface` gekapselt
  (`src/AI/`), sodass Anpassungen lokal bleiben.
- Strategie: einmal pro Monat `composer outdated` prüfen; Beta-Releases
  nur in einem eigenen Branch mit vollständiger Test-Suite
  (`phpunit`, `phpstan`, E2E) einführen; Produktions-Deployment nur mit
  fixiertem Lockfile (`composer install`, nie `composer update`).
  Sicherheitsadvisories werden über den CI-Job `composer audit` gemeldet
  und sofort (außerhalb des Monatsrhythmus) eingespielt.
