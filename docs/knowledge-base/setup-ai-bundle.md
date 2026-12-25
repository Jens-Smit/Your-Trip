# Symfony AI Bundle Setup (offizielle Doku geprüft)

Quellen: ai.symfony.com (Cookbook „AI Bundle Fast Track“), symfony.com/doc/current/ai/bundles/ai-bundle.html, Packagist (Versionsstand).

## Pakete (verifizierte Versionen, Stand v1.0.0-BETA1)

```bash
composer require symfony/ai-bundle        # v1.0.0-BETA1 → minimum-stability: beta
composer require symfony/ai-agent         # AgentInterface, ^1.0
composer require symfony/ai-open-ai-platform  # OpenAI-Platform-Bridge, ^1.0
```

Wichtig ab v1.0: **Platform-Bridges sind eigene Pakete** (openai, anthropic,
mistral, ollama ...). `minimum-stability: beta` + `prefer-stable: true` nötig.

## Konfiguration (`config/packages/ai.yaml`, verifiziert)

```yaml
ai:
    platform:
        openai:
            api_key: '%env(OPENAI_API_KEY)%'
    agent:
        trip_planner:
            platform: 'ai.platform.openai'
            model: '%env(AI_PLANNER_MODEL)%'
            prompt: |
                ... strikte JSON-Struktur vorgeben ...
        companion:
            platform: 'ai.platform.openai'
            model: '%env(AI_COMPANION_MODEL)%'
            prompt: '...'
```

Services: `ai.platform.openai`, `ai.agent.trip_planner`, `ai.agent.companion`.

## Verwendung im Code (offizielle API)

```php
use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;

$messages = new MessageBag(Message::ofUser($prompt));
$content = $agent->call($messages)->getContent();  // Achtung: Rückgabe ist
                                                   // iterable|object|string|null
\assert(is_string($content));                     // → für PHPStan/Typsicherheit
```

Injektion über `#[Autowire(service: 'ai.agent.trip_planner')]`.

## Bewährtes Muster dieses Projekts (verifiziert)

1. **Ports & Adapter**: `App\AI\TripPlannerAgentInterface` kapselt den Agent;
   die Domain hängt NIE direkt an `AgentInterface`.
2. **Strikte JSON-Antwort** statt `response_format`/`asObject()`: Der Prompt
   definiert das Schema; `AiTripDraftGenerator` validiert jeden Knoten
   (fehlende Tage/invalide Aktivitäten → `InvalidTripDraftException`).
   Grund: robust, Framework-unabhängig und vollständig unit-testbar.
3. **Fallback statt harter KI-Pflicht**: Schlägt der Agent fehl (kein Key, Netzwerk,
   kaputtes JSON) oder ist das KI-Limit/Token-Budget erschöpft, erzeugt
   `TripPlanningService` über den `DeterministicTripDraftGenerator` einen
   transparent als „ohne KI erstellt“ gekennzeichneten Default-Entwurf
   (Betreiber-Entscheidung; die Session schlägt nicht mehr fehl, die Session-
   Warnungen nennen den Grund).
4. **Plausibilität nach der KI** (nie der KI vertrauen): `TripDraftValidator`
   prüft Tagesrhythmus, Überlappungen, Aktivitäten/Tag und Reisezeiten per
   Haversine. Warnungen werden an der Session gespeichert und im UI angezeigt.
5. **Tests ohne API-Key** (verifiziert): Im Test-Env die Ports überschreiben:
   ```yaml
   # config/packages/test/services.yaml
   services:
       App\AI\TripPlannerAgentInterface:
           class: App\Tests\Support\CannedTripPlannerAgent    # → feste, valide KI-Antwort
       App\AI\CompanionAgentInterface:
           class: App\Tests\Support\FakeCompanionAgent         # → feste Antwort
   ```
   Die echten `ai.platform.*`/`ai.agent.*`-Services werden dadurch nie
   instanziiert – kein Netzwerkzugriff in Tests.

## Kosten-Nachvollziehbarkeit

Token-Usage je Call: `$agent->call($messages)->getMetadata()->get('token_usage')`
(`getPromptTokens()/getCompletionTokens()/getTotalTokens()`) – für das
KI-Kosten-Logging (ROADMAP Phase 9) vorgesehen.
