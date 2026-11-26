# Quality Gate: PHPStan Level 9 + Teststrategie

## PHPStan Level 9 (verifiziert: 0 Fehler)

```bash
composer require --dev phpstan/phpstan
vendor/bin/phpstan analyse --no-progress
```

`phpstan.neon.dist`:

```neon
parameters:
    level: 9
    paths: [src, tests]
    excludePaths: [src/Kernel.php]
    treatPhpDocTypesAsCertain: false
    reportUnmatchedIgnoredErrors: false
    ignoreErrors:
        # Doctrine weist primaere IDs per Reflection zu; "never assigned int"
        # ist ein bekanntes False Positive bei `private ?int $id = null`.
        -
            identifier: property.unusedType
            path: src/Entity/*
```

## Level-9-Regeln, die in diesem Projekt relevant waren (alle verifiziert)

1. `repositoryClass`-Attribute brauchen den korrekten Import
   (`use App\Repository\X;`) – sonst „Class not found“
2. Arrays brauchen vollständige Iterable-Typen:
   `@param list<Place> $places`, `@return list<string>`,
   `@var array<string, mixed>`, Collections als `Collection<int, T>`
3. Kein `mixed`-Cast: `(int) $payload['x']` → vorher `is_int()`-Narrowing
4. Rückgabewerte von Fremd-APIs engen: `getContent()` → `assert(is_string($c))`
5. DTO/Form-Daten: `$form->getData()` ist `mixed` → `instanceof`-Prüfung
6. Redundante `assert($x instanceof Interface)` nach typisierten
   Container-Gettern entfernen
7. `method_exists`-Guards für bekannte Klassen sind „always true“

## Teststrategie (verifiziert: 52 Tests, 163 Assertions, grün)

- **Unit**: TripDraftValidator (6 Regeln), AiTripDraftGenerator (6 Fehlerpfade),
  DeterministicTripDraftGenerator, TripPlanningService (KI + Fallback),
  AffiliateRedirectResolver (4 Sicherheitsfälle), Distanz, DTO-Constraints
- **Funktional** (WebTestCase + dateibasiertes SQLite + sync-Messenger):
  öffentliche Seiten, anonymer Planungs-Flow inkl. Status-Endpunkt,
  Registrierung/Login, Reise speichern, Rechte (403 fremder Trip),
  Itinerary-Bearbeitung, Affiliate-Redirect + Klick-Log, Companion
- **Regeln aus AGENT_GUIDELINES**: jede Funktion bekommt Tests; Fehlerpfade
  sind Pflicht; Coverage allein ist kein Qualitätsnachweis (Plan 16.2)

## Standards (definiert in AGENT_GUIDELINES.md)

- `declare(strict_types=1)` überall, finale Klassen (außer Entities),
  readonly-Promotion wo möglich, keine Geschäftslogik in Twig
