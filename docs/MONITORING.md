# Monitoring und Betrieb (AP-11, Audit P2.1)

## Bereitgestellt (Code/CI, ohne Betreiber-Entscheidung lauffähig)

- Health/Readiness: `/health` (ohne DB, kein Crash-Loop bei DB-Ausfall) und
  `/health/ready` (DB-Check, 503 bei Nichterreichbarkeit); Docker-Healthcheck
  nutzt `/health`.
- Queue-Überwachung ohne DB-Zugriff: `php bin/console app:messenger:stats`
  (Nachrichten je Queue inkl. `failed`; für Cron/Alarmierung auswertbar).
- Retention-Jobs: produktiv über den Scheduler-Container eingeplant
  (compose-Service `scheduler`: stündlich `app:planning-sessions:purge`,
  täglich `app:ai-usage:purge`, `app:affiliate:link-check --limit=50` und
  `app:billing:sync`). Ohne Docker per Cron (z. B. täglich 03:00 UTC):
  - `php bin/console app:planning-sessions:purge`
  - `php bin/console app:ai-usage:purge --days=365`
  - `php bin/console app:affiliate:link-check --limit=50`
  - `php bin/console app:billing:sync` (PB-8: Abgleich der Premium-Abos mit
    Mollie als Sicherheitsnetz fuer verpasste Webhooks)
- Metriken (aggregiert, datenschutzkonform):
  `php bin/console app:metrics:report` – Konten, Reisen, Sitzungen,
  KI-Generierungen (Erfolg/Fallback), Affiliate-Klicks sowie (RI-4) die
  aggregierten Zaehler uebernommener Unterkuenfte und Mahlzeiten. Keine
  personenbezogenen Daten.
- Strukturierte Anwendungslogs (Monolog, rotierend, `MONOLOG_MAX_FILES`);
  Meldungen ohne API-Schlüssel.
- Externer Dienst OpenRouteService (RI-5, Routing zwischen Planelementen):
  hartes 5-s-Timeout, Fehlerklassifizierung, 24-h-Positiv-Cache je Route/Profil
  und 24-h-Negativ-Cache gegen Request-Sturms; ohne `ORS_API_KEY` stellt sich
  das System wie zuvor dar (Luftlinien-Hinweis). ORS-Fehler erscheinen als
  `info`-Logeinträge mit Statuscode und brechen nie einen Seitenaufruf ab.
  Kontingentueberwachung ist Betreiber-Aufgabe (RI-H-1).

## Fehlertracking: GlitchTip (Entscheidung getroffen)

GlitchTip (self-hosted, Sentry-API-kompatibel) ist das Entscheidungs-
ergebnis des Betreibers und im Code integriert:

- `sentry/sentry-symfony` ist installiert; `SENTRY_DSN` (Client-Key des
  GlitchTip-Projekts) wird als Umgebungsvariable injiziert (Deployment-
  Workflow, compose.yaml, .env.example). Ohne DSN ist das Bundle inaktiv
  (Entwicklung/Tests). `send_default_pii: false` ist gesetzt.
- `app:deployment:check` verlangt `SENTRY_DSN` in Produktion.
- Alarmierung in GlitchTip einrichten auf:
  1. neue Issues/Exceptions (inkl. 5xx- und DB-Fehler),
  2. wachsende `failed`-Queue (`app:messenger:stats`, z. B. per Cron mit
     Alarm bei > 0 Nachrichten),
  3. hohe Fallback-Quote der KI-Generierungen (`app:metrics:report`).
  4. fehlgeschlagene Premium-Zahlungen: `MollieService` loggt bei jeder
     fehlgeschlagenen Zahlung einen ERROR (`Premium-Zahlung fehlgeschlagen`)
     und setzt das Abo auf `past_due` - Alarm auf dieses Issue einrichten
     (Betreiber-Hinweis an den Nutzer erfolgt automatisch per E-Mail).
- Correlation: jede Anfrage erhält im Sentry-SDK eine Trace-ID; Monolog-
  Meldungen bleiben rotierend auf dem Host (siehe oben).

## CI/CD-Betriebschecks fuer die Messenger-Pipeline

- Deploy-Pipeline (`.github/workflows/deploy.yml`): prueft nach jedem
  Deployment per SSH, dass der Messenger-Worker-Container (`worker`)
  laeuft, legt die Queue-Tabelle einmalig an (`messenger:setup-transports`,
  da `auto_setup=0` konfiguriert ist), gibt `app:messenger:stats` aus und
  laesst den Deploy fehlschlagen, wenn der Worker in den letzten zehn
  Minuten `Destination enrichment failed` geloggt hat oder Nachrichten
  aelter als eine Stunde in der Queue warten. Der Deploy-Tarball schliesst
  `compose.override.yaml` aus, damit der Entwicklungs-Override den VPS
  nicht erreicht (offener Punkt A1 im Soll-Ist-Abgleich).
- Monitoring-Workflow (`.github/workflows/monitoring.yml`): taeglich
  geplanter SSH-Check (04:35 UTC) mit denselben Kriterien plus einer
  Liste der letzten zehn `geo_import_run`-Eintraege; schlaegt fehl bei
  drei oder mehr fehlgeschlagenen Laeufen in 24 Stunden sowie bei Laeufen,
  die laenger als 30 Minuten im Status `running` haengen (Symptom des
  Vorfalls vom 20.12.2026: 210 verdeckte `The EntityManager is closed.`-
  Fehler, sichtbar erst per `messenger:failed:show`). GitHub
  benachrichtigt bei Fehlschlag per E-Mail (Schedule laeuft nur auf dem
  default branch, Secrets wie bei deploy.yml).
- CI-Integration (`.github/workflows/ci.yml`, Job `messenger-integration`):
  baut das Produktions-Image, startet Postgres und einen Overpass-Stub in
  einem Docker-Netzwerk und durchlaeuft die komplette asynchrone Kette:
  Dispatch ueber `app:destination:enrich` in die Doctrine-Queue, Konsum
  durch einen echten `messenger:consume`-Lauf und Pruefung, dass der
  Handler Aktivitaeten in die Datenbank geschrieben und den Lauf
  abgeschlossen hat. Die bisherigen Test-Jobs laufen mit `sync://` und
  koennen Fehler dieser Kette nicht finden.
