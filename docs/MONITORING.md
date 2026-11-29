# Monitoring und Betrieb (AP-11, Audit P2.1)

## Bereitgestellt (Code/CI, ohne Betreiber-Entscheidung lauffähig)

- Health/Readiness: `/health` (ohne DB, kein Crash-Loop bei DB-Ausfall) und
  `/health/ready` (DB-Check, 503 bei Nichterreichbarkeit); Docker-Healthcheck
  nutzt `/health`.
- Queue-Überwachung ohne DB-Zugriff: `php bin/console app:messenger:stats`
  (Nachrichten je Queue inkl. `failed`; für Cron/Alarmierung auswertbar).
- Retention-Jobs (Cron, z. B. täglich 03:00 UTC):
  - `php bin/console app:planning-sessions:purge`
  - `php bin/console app:ai-usage:purge --days=365`
  - `php bin/console app:affiliate:link-check --limit=50`
- Metriken (aggregiert, datenschutzkonform):
  `php bin/console app:metrics:report` – Konten, Reisen, Sitzungen,
  KI-Generierungen (Erfolg/Fallback), Affiliate-Klicks. Keine
  personenbezogenen Daten.
- Strukturierte Anwendungslogs (Monolog, rotierend, `MONOLOG_MAX_FILES`);
  Meldungen ohne API-Schlüssel.

## Betreiber-Entscheidung erforderlich (FINAL_TASKS H-x, nicht automatisiert)

Fehlertracking/Alarmierung (GlitchTip self-hosted vs. SaaS) ist eine
Betreiber-Entscheidung (Datenschutz-Abschätzung, AVV). Sobald entschieden:

1. `composer require sentry/sentry-symfony` im Rahmen eines eigenen PRs
   (neue Abhängigkeit: Begründung + Kompatibilitätsprüfung, Regel 2 der
   Agent-Guidelines).
2. DSN als `SENTRY_DSN` injizieren (nie im Repository); Sampling bewusst
   konfigurieren; PII-Scrubbing aktivieren.
3. Alarmierung auf: `/health/ready`-Fehlschläge, wachsende `failed`-Queue
   (`app:messenger:stats`), Fallback-Quote der KI-Generierungen
   (`app:metrics:report`).

Bis dahin gilt: kein Live-Monitoring eingerichtet – Aussagen dazu sind
nicht Teil der Release-Empfehlung.
