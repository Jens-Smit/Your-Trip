# AI-Agent-Aufgabenplan – YourTrip Release-Finalisierung und Affiliate-Ausbau

**Stand:** 2026-11-29
**Verbindliche Grundlagen:** [Implementierungsauftrag](IMPLEMENTIERUNGSAUFTRAG.md) · [Release-Readiness-Audit](YourTrip_Release_Readiness_Audit.md) · `ARCHITECTURE.md` · `AI_ARCHITECTURE.md` · `DATABASE.md` · `SECURITY.md` · `ROADMAP.md` · `feature-status.md` · [AFFILIATE_PARTNERS](AFFILIATE_PARTNERS.md)

**Teilung der Verantwortung:** Alles in diesem Dokument erledigt der Coding-Agent (AI-Agent). Alles in [FINAL_TASKS_HUMAN.md](FINAL_TASKS_HUMAN.md) erledigt ausschließlich der Betreiber (Hume): Partner-Registrierung, Freigaben, Zugangsdaten, Produktionsgeheimnisse, rechtliche Endprüfung, Release-GO. Der Agent simuliert oder automatisiert diese Schritte niemals (Implementierungsauftrag, Abschnitte 9 und 10).

## Arbeitsweise (verbindlich, aus Implementierungsauftrag Abschnitt 1)

1. Vor jedem Paket den aktuellen Repository-Stand prüfen; dieser Plan kann veraltet sein.
2. Ein Arbeitspaket pro Auftrag, in der Priorität P0 vor P1 vor P2. Kein P0-Paket überspringen.
3. Keine Attrappen, Demo-Integrationen oder TODO-Kommentare statt Implementierung.
4. Schemaänderungen ausschließlich über Doctrine-Migrationen; gegen leere und bestehende Datenbank testen; keine destruktive Migration ohne Backup-/Rollback-Plan.
5. Keine erfundenen API-Endpunkte, -Felder, Partner-IDs, Provisionssätze oder Tracking-Parameter; nur offizielle, verifizierte Partnerdokumentation. Unverifizierbares als manuell zu klären dokumentieren.
6. Kein Scraping von Partnerportalen, keine automatisierte Partner-Anmeldung, keine Nutzung nicht dokumentierter Endpunkte.
7. Partner-Credentials nur verschlüsselt (`SecretCipher`, `AFFILIATE_ENCRYPTION_KEY`), niemals in Logs, Twig, JSON-Responses oder Exceptions.
8. Nach jedem Paket ausführen: `vendor/bin/phpunit`, `vendor/bin/phpstan analyse`, `composer audit`, `php bin/console doctrine:schema:validate`; danach `feature-status.md` und betroffene Dokumentation aktualisieren.
9. Abschlussbericht je Paket nach Abschnitt 23 des Implementierungsauftrags. Niemals Live-Status behaupten, der nicht mit einem Test belegt ist.

## Bestandsaufnahme gegen den Implementierungsauftrag (Stand 2026-11-28)

**Erledigt (nicht erneut umsetzen):**

- Teil B Affiliate-Kern: Status-Lifecycle mit validierten Übergängen und Audit-Log, Partnerkatalog (`config/packages/affiliate.yaml`), Onboarding-Assistent, verschlüsselte Credentials (AES-256-GCM, Fail-closed), Verbindungstest, Testlink, Aktivierung nur nach Betreiberbestätigung, Angebotsverwaltung, Klick-Statistik, Redirect-Sicherheit (HTTPS, Host-Allowlist, CRLF-Schutz, GET-only, Rate Limit 60/Stunde).
- Travelpayouts-Adapter gegen die offizielle Links-API (HTTP-Mock-Tests; nicht als live bestätigt).
- Migration `Version20260201120000` (Bestandsdaten erhalten, Altangebote erhalten Modus `manual`).
- Audit P0.1 bis P0.7 (soweit dort abgehakt), Messenger-Worker in `compose.yaml` inkl. `failed`-Transport, 101 PHPUnit-Tests, PHPStan Level 9, `composer audit` ohne Advisories.

**Teilweise erledigt:** P0.1 (Deployment-Check offen), P0.2 (Startverhalten bei DB-Ausfall offen), P0.4 (Bestandsmigration-Test offen), P0.8 (Betreiberangaben und fachkundige Prüfung offen), P1.1 (Retry/Idempotenz-Test/Überwachung offen), P1.3 (weitgehend umgesetzt, siehe Release-Prüfung), P1.8 (Log-Retention offen).

**Offen:** P1.2, P1.4, P1.5, P1.6-Rest (Login/Registrierung), P1.7, P1.9-Entscheidung, P1.10-Rest, P1.11 sowie der P2-Katalog (siehe Arbeitspakete unten und Audit-Abschnitte 3 bis 5).

**Release-Prüfung 2026-11-28 (verifiziert gegen den Code, PR #5 berücksichtigt):**

Erledigt seit der letzten Planung (PR #5, `7b61327`): AP-10 weitgehend umgesetzt – GeoNames-Basisimport (CC BY 4.0, `DataSource`-Herkunft, idempotent), Overpass-Anreicherung (ODbL), Destination-Manager `/admin/destinations` (Suche, Import-/Anreicherungsläufe, Retry, Duplikate-Merge, CSV-Import/-Export), Freitext-Destinationssuche im Wizard, Affiliate-Matching für Unterkünfte.

Verifiziert offen (Belege je Punkt im Audit, Abschnitt „Release-Prüfung“):

- AP-5: kein Rate Limiting für Login/Registrierung (`config/packages/security.yaml` ohne `login_throttling`).
- AP-6: kein `symfony/mailer` in `composer.json`, keine `MAILER_DSN` – E-Mail-Verifikation, Passwort-Reset, Datenexport und Kontolöschung sind nicht implementiert. Hinweis: AP-6 erfordert zusätzlich `composer require symfony/mailer` inklusive Lockfile-Update und ist daher nur in einer Umgebung mit Composer-Laufzeit sauber umsetzbar.
- AP-9: kein Playwright, kein E2E-Verzeichnis unter `tests/`.
- AP-1-Rest: kein Deployment-Check (kein Command in `src/Command`).
- AP-2-Rest: keine Backup-/Restore-Skripte (kein `pg_dump` im Repository); PHPUnit läuft weiter auf SQLite.
- AP-3: keine `token_usage`-Erfassung.
- AP-4: Validator-Erweiterungen offen.
- AP-8-Rest: Dublettenprüfung für Angebote, Reisezeitraum/Saison-Feld, Link-Health-Check, Feed-/Conversion-Import nicht im Code.
- AP-11: kein Monitoring/Fehlertracking (kein Sentry/GlitchTip).

Fachliche Einschätzung: NO-GO gemäß Release-Checkliste (Audit, Abschnitt 8); minimal für GO sind AP-5, AP-6, AP-1-Rest, AP-9 sowie Backup-/Restore-Skripte. Der CI-Status der letzten Commits ist über die GitHub-API nicht abrufbar; vor einer GO-Entscheidung auf der Actions-Seite prüfen.

## Arbeitspakete

### AP-1 (P0) Deployment-Prüfungen und Startverhalten

- [x] Deployment-Check (`app:deployment:check`, CI-Job `deployment-check`) prüft `APP_ENV=prod`, `APP_DEBUG=0`, `APP_SECRET`, `DATABASE_URL`, `MESSENGER_TRANSPORT_DSN`, `AFFILIATE_ENCRYPTION_KEY`; kontrollierter Abbruch ohne Secret-Ausgabe (Audit P0.1).
- [x] Startverhalten definiert: `/health/ready` 503, `/health` ohne DB-Aufruf, Worker `--sleep=1` + `restart: unless-stopped`; dokumentiert in SECURITY.md (Audit P0.2).
- Abnahme: Check läuft in CI gegen eine Beispiel-Umgebung; Fehlkonfiguration bricht kontrolliert ab.

### AP-2 (P1) Datenbank: Bestandsmigration, PostgreSQL-Integration, Restore-Dokumentation

- [x] Migration gegen eine Datenbank mit vorherigem Release-Schema getestet und dokumentiert (`tests/Functional/MigrationFromPreviousReleaseTest.php`, laeuft im CI-Job `postgres-integration`; Audit P0.4).
- [x] Rollback- beziehungsweise Forward-Fix-Strategie dokumentiert (DATABASE.md, Abschnitt Bestandsmigration/Rollback).
- [x] PHPUnit in CI zusätzlich gegen PostgreSQL (Job `postgres-integration`, Schema-Reset je Test; Audit P1.2).
- [x] Backup-/Restore-Skripte (`scripts/db/backup.sh`, `restore.sh`) inkl. Doku in DATABASE.md; Echtausführung des Restore-Tests obliegt dem Betreiber (FINAL_TASKS H-5).
- Abnahme: Migration läuft gegen Bestands- und Leerschema; Restore-Schritte sind ohne Spezialwissen wiederholbar.

### AP-3 (P1) KI-Betrieb: Nutzung, Kosten, Grenzen

- [x] Je Generierung persistiert: `AiGenerationUsage` (usedAi, Provider, Modell, Promptversion, Ergebnisstatus, Laufzeit, Fallback, token_usage aus Agent-Metadaten; Audit P1.4).
- [x] Nutzung begrenzt: 10 KI-Generierungen pro IP/Tag, globales Tages-Tokenbudget `AI_DAILY_TOKEN_BUDGET` (`AiUsageGuard`, SECURITY.md/AI_ARCHITECTURE.md); genau ein Anbieteraufruf je Anfrage (keine automatischen Wiederholungen).
- [x] Fallback-Ergebnisse in der UI transparent gekennzeichnet (`trip_planning_session.used_ai`, Migration `Version20260501120000`, Badge im Ergebnis-Template, Functional-Test).
- [x] Fehlerlogs ohne API-Schlüssel; Regressionstests fuer fehlerhaftes JSON, Timeouts und Provider-Ausfall (`TripPlanningServiceTest` inkl. Log-Redaktions-Pruefung).
- [x] Symfony-AI-Beta-Abhängigkeiten bewertet; Lockfile fixiert, Upgrade-Strategie dokumentiert (AI_ARCHITECTURE.md, docs/DEPENDENCY_MANAGEMENT.md).
- Abnahme: Kosten und Fehlerraten sind auswertbar; unlimitierte KI-Nutzung ist nicht möglich.

### AP-4 (P1) Reiseplan-Validierung erweitern

- [x] Tagesanzahl/-indizes zum angefragten Zeitraum prüfen; doppelte Aktivitäten erkennen (TripDraftValidator, Unit-Tests; Audit P1.5).
- [x] Negative Kosten werden beim Mapping geklemmt; unbekannte Place-Slugs erzeugen Warnungen.
- [x] Budgetkonsistenz: Warnung bei überschrittenem Budget; Reisezeit ausdrücklich als Luftlinien-Schätzung gekennzeichnet.
- [x] Luftlinienentfernung nie als Fahrstrecke/Fahrzeit dargestellt (Warnungstext, UI-Hinweis im Ergebnis-Template); fehlende Geodaten erzeugen eine Warnung (TripDraftValidator, Tests).
- [x] Evaluierungsfälle (Familienreise, Rundreise, kurzer Aufenthalt, knappe Budgets) als Regressionstests gepflegt (`tests/Unit/TripDraftValidatorEvaluationTest.php`).
- Abnahme: ungültige Drafts werden nicht ungeprüft persistiert; Warnungen sind für Nutzer verständlich.

### AP-5 (P1) Rate Limiting vervollständigen

- [x] Login rate-limitiert (`login_throttling`, `LoginRateLimiter`, 5/15 Min je Username+IP); Registrierung 5/Stunde je IP mit HTTP 429 (Audit P1.6).
- [x] Planungssitzungen pro Konto begrenzt (10/Stunde je Nutzer, cache-basiert; Functional-Test). Seit der Login-Pflicht für `/plan` (Migration `Version20260801120000`) existieren keine anonymen Sitzungen mehr; die Limits sind auf Nutzer-IDs umgestellt.
- [x] `TRUSTED_PROXIES` (default leer) + `trusted_headers: x-forwarded-for`; dokumentiert in SECURITY.md.
- [x] Limits und Fehlermeldungen in SECURITY.md und feature-status.md dokumentiert.
- Abnahme: Missbrauch kann Kosten nicht unbegrenzt erhöhen; normale Nutzer werden nicht unverhältnismäßig blockiert.
- Hinweis: Plan-Wizard, Companion und Affiliate-Redirect sind bereits rate-limitiert.

### AP-6 (P1) Benutzerkonto vervollständigen

- [x] E-Mail-Verifikation mit Einmal-Token (24 h, SHA-256-Hash); `MAILER_DSN`/`MAILER_FROM` als Konfigurationsfeld, Versanddienst bleibt Betreiber-Entscheidung (H-4).
- [x] Passwort-Reset mit Einmal-Token (60 min), ohne Account-Enumeration.
- [x] Kontolöschung mit Passwort-Wiederholung + CSRF; Reisen des Nutzers werden mitgelöscht (dokumentiert).
- [x] Datenexport als JSON-Download (Profil, Reisen, Tage, Aktivitäten).
- [x] Keine Offenlegung vorhandener Adressen; Functional-Tests für alle Pfade (`AccountFeatureTest`).
- Abnahme: Nutzer können Konto verifizieren, wiederherstellen, exportieren und löschen (Audit P1.7). Erst danach dürfen entsprechende Aussagen auf der Rechtsseite veröffentlicht werden.

### AP-7 (P1) Retention und Datenminimierung abschließen

- [x] Aufbewahrungsfristen definiert und umgesetzt: rotierende Logs (`MONOLOG_MAX_FILES`, Standard 14 Tage), `app:ai-usage:purge` (365 Tage), Planungssitzungen 48 h (bestehend); dokumentiert in SECURITY.md (Audit P1.8).
- [x] Datenminimierung bei KI-Prompts dokumentiert (AI_ARCHITECTURE.md: Inhalt des Prompts, explizite Nicht-Aufnahme personenbezogener Daten).
- Abnahme: Löschprozesse sind getestet, nachvollziehbar und wiederholbar.

### AP-8 (P1) Affiliate-Ausbau (nur mit verifizierten Partnergrundlagen)

- [x] Dublettenprüfung (Partner + Ziel-URL, `findDuplicate`), Ablehnung im Admin-Formular (Functional-Test).
- [x] Feld `travelSeason` an `AffiliateOffer` inkl. Migration `Version20260401120000` und Admin-Formular.
- [x] `app:affiliate:link-check` (Limit, 1 s Pause, nur `linkVerifiedAt`-Update, kein Auto-Deaktivieren).
- [ ] BLOCKIERT (Betreiber, H-2): Angebotsimport (`AffiliateOfferImporterInterface`) nur fuer freigegebene offizielle Feeds/APIs; idempotent; Importfehler ueberschreiben keine korrekten Bestandsdaten. Kein Feed freigegeben, daher bewusst nicht implementiert.
- [ ] BLOCKIERT (Betreiber, H-7): Conversion-Import (`AffiliateConversionImporterInterface`) erst nach Klaerung von Report-API-Zugang und Nutzungsbedingungen (Travelpayouts); externe Transaktions-ID idempotent; Status pending/approved/rejected/paid abbilden.
- [ ] BLOCKIERT (Betreiber): Weitere Adapter (Booking.com/CJ, GetYourGuide, Expedia Creator) erst nach manueller Verifikation der offiziellen Linkwerkzeuge; vorher bewusst keine Implementierung.
- [ ] Keine Provisionen aus Klicks schätzen; Reporting trennt Klicks und importierte Conversions klar.
- Abnahme: jede neue Funktion hat Unit- und Functional-Tests mit HTTP-Mocks; kein Test löst echte Partneraufrufe aus.

### AP-9 (P1) E2E-Tests

- [x] Playwright integriert (`tests/e2e`, eigener Webserver, Desktop+Mobile-Projekt); CI-Job `e2e` (Audit P1.11).
- [x] Specs: Registrierung/Login/Logout, Reise planen/speichern, Übersicht, Affiliate-Redirect-Sicherheit; Companion und pausierte Partner folgen im E2E-Ausbau.
- [x] JavaScript-Fehler, Konsolen-Fehler und fehlende Assets sind Testfehler (`tests/e2e/specs/fixtures.ts`, Auto-Fixture in allen Specs); Mobile-Viewports laufen im Projekt `mobile-chromium` (Pixel 7).
- Abnahme: Kernworkflows laufen automatisiert im Browser; ein Release hängt nicht allein an grünen Unit-Tests.

### AP-10 (P1) Initialdaten und redaktioneller Admin-Bereich

- [x] Reproduzierbare Fixtures (`fixtures/destinations/luebeck.json`, `app:fixtures:load`, idempotenter Upsert; CI-E2E-Seed nutzt den Weg; Functional-Test; Audit P1.3).
- [x] Datenquelle, Lizenz/Nutzungsbedingungen und Aktualisierungsdatum pro Datensatz: `DataSource` (Lizenz, Attribution, Terms-URL) plus `last_synced_at`/`last_enriched_at` auf Destination/Place; Fixture-Import setzt Provenienz.
- [x] Admin-Bereich fuer Destinationen/Places erweitert (anlegen, bearbeiten, veröffentlichen/deaktivieren je Destination und Place, `ROLE_ADMIN` plus CSRF; Functional-Tests).
- [ ] BLOCKIERT (Betreiber): Vor Livegang mindestens eine qualitativ gepruefte Destination mit ausreichend Places (Inhaltsentscheidung); Muster-Datensatz Luebeck als Fixture vorhanden.
- Abnahme: frische Umgebung ist mit dokumentiertem Prozess befüllbar; Admin pflegt Inhalte ohne Datenbankzugriff.

### AP-11 (P2) Betrieb und Qualität (nach stabilem Kern)

- [ ] BLOCKIERT (Betreiber-Entscheidung): Monitoring/Fehlertracking (GlitchTip self-hosted vs. SaaS) und Alarmierung warten auf die Betreiber-Entscheidung (docs/MONITORING.md); Messenger-Queue-Ueberwachung ist umgesetzt (`app:messenger:stats`).
- [x] Messenger-Restpunkte: Retry-Strategie bewusst konfiguriert (`retry_strategy`, 3 Versuche, exponentieller Backoff), Idempotenz-/Doppelzustellungstest vorhanden (`MessengerStatsAndIdempotencyTest`), Queue-Ueberwachung via `app:messenger:stats` (Audit P1.1).
- [x] CI/CD: Docker-Build mit unveränderlichem SHA-Tag plus Smoke-Test vorhanden (Job `docker-build`); Migration gegen leere PostgreSQL-DB und Bestandsmigration-Test in CI; Image-Schwachstellenpruefung und Deployment-Automatisierung bleiben Betreiber-Entscheidungen (Doku: docs/MONITORING.md).
- [x] Dependency-Management dokumentiert (docs/DEPENDENCY_MANAGEMENT.md: Update-Strategie, Sicherheitsupdates, Beta-Abhaengigkeiten; `composer audit` in CI).
- [x] SEO-Grundlagen umgesetzt (Title/Meta-Description, Canonical, Open Graph, robots.txt, `/sitemap.xml`, saubere 404-Seite; Functional-Tests).
- [x] Accessibility-Basics umgesetzt (Skip-Link, `aria-label` fuer Navigation, `role=alert` fuer Flash-Meldungen, `lang`, Form-Labels; Basis geprueft - vollstaendiges Audit bleibt Betreiber/Dienstleister).
- [x] Produkt- und KI-Qualitaetsmetriken datenschutzkonform erfasst (`app:metrics:report`: nur aggregierte Zaehler, keine personenbezogenen Daten; Functional-Test).
- [ ] BEWUSST ZURUECKGESTELLT (P2, nach stabilem Release-Kandidaten): Tailwind-Build statt manuellem CSS, Stimulus-Controller; manuelles CSS bleibt pflegbar, Uebernahme als eigener PR mit visuellem Review.

### AP-12 (fortlaufend) Dokumentation und Berichte

- [x] Nach jedem Paket werden `feature-status.md`, betroffene technische Dokumente und das Audit aktualisiert (in diesem Umsetzungsdurchlauf geschehen; als Dauerregel verbindlich).
- [x] Abschlussbericht je Paket nach Vorgabe Abschnitt 23 im PR-Bericht; Release-Empfehlung nur mit belegten Tests.

## Reihenfolge und Abhängigkeiten

1. AP-1 zuerst (P0).
2. AP-3, AP-4, AP-5 sind unabhängig voneinander umsetzbar.
3. AP-6 benötigt die Mailer-Entscheidung des Betreibers (FINAL_TASKS H-4).
4. AP-8: Dublettenprüfung, Saison-Feld und Link-Health-Check sind unabhängig umsetzbar; Feed- und Conversion-Import warten auf Betreiberklärungen (H-2, H-7); weitere Adapter warten auf die manuelle Verifikation der Linkwerkzeuge.
5. AP-9 nach AP-1 und AP-5; AP-10 vor dem Livegang-Inhalt; AP-11 nach stabilem Release-Kandidaten.
