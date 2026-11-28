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
4. Bei jedem Fehler greift der deterministische `DeterministicTripDraftGenerator`.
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
