# YourTrip – Release-Readiness-Audit und Umsetzungsplan

**Basis:** statische Prüfung des hochgeladenen Repository-Snapshots `Your-Trip-main-1.zip`  
**Ziel:** YourTrip Consumer technisch, funktional und betrieblich für einen öffentlichen Release vorbereiten  
**Priorität:** P0 = Release-Blocker · P1 = vor öffentlicher Veröffentlichung erforderlich · P2 = sinnvoll für den stabilen Betrieb · P3 = nach dem MVP möglich

## Umsetzungsstand (Update 2026-11-29, Offene-Punkte-Durchlauf)

Umsetzung der offenen AP-Punkte aus `docs/AI_AGENT_TASKPLAN.md`
(Verifikation: PHPUnit 178 Tests, 1 Skip auf SQLite - Bestandsmigrationstest
laeuft im CI-Job `postgres-integration`; PHPStan Level 9 ohne Fehler;
`composer audit` ohne Advisories; E2E-Specs kompilieren, Browserlauf in CI):

- **AP-2 (Rest)**: Bestandsmigration-Test gegen das vorherige
  Release-Schema inkl. Bestandsdaten
  (`tests/Functional/MigrationFromPreviousReleaseTest.php`); Rollback-/
  Forward-Fix-Strategie in DATABASE.md dokumentiert.
- **AP-3 (Rest)**: Nutzungslimits (10 KI-Generierungen/Tag je IP,
  globales Tages-Tokenbudget `AI_DAILY_TOKEN_BUDGET` via `AiUsageGuard`);
  Fallback-Ergebnisse in der UI transparent gekennzeichnet
  (`trip_planning_session.used_ai`, Migration `Version20260501120000`);
  Log-Redaktion regressionstested; Beta-Upgrade-Strategie dokumentiert.
- **AP-4 (Rest)**: fehlende Geodaten erzeugen Warnung; Luftlinie wird nie
  als Fahrstrecke/Fahrzeit dargestellt (Validator + UI-Hinweis);
  Evaluierungsfälle als Regressionstests gepflegt.
- **AP-5 (Rest)**: anonyme Planungssitzungen 10/Stunde je IP
  (cache-basiert, keine dauerhaft gespeicherten personenbezogenen Daten).
- **AP-7**: Aufbewahrungsfristen umgesetzt (rotierende Logs 14 Tage,
  `app:ai-usage:purge` 365 Tage); Prompt-Datenminimierung dokumentiert.
- **AP-9 (Rest)**: JS-/Konsolen-Fehler und fehlende Assets sind
  Testfehler (E2E-Auto-Fixture); Mobile-Viewports laufen im Projekt
  `mobile-chromium`.
- **AP-10 (Rest)**: reproduzierbare Fixtures (`fixtures/`, `app:fixtures:load`,
  idempotent), Admin-CRUD für Destinationen/Places (anlegen, bearbeiten,
  veröffentlichen/deaktivieren, CSRF, ROLE_ADMIN).
- **AP-11**: Messenger-Retry-Strategie (3 Versuche, exponentieller
  Backoff), Doppelzustellungstest, Queue-Überwachung `app:messenger:stats`;
  SEO-Grundlagen (Meta/Canonical/OG, robots.txt, sitemap.xml, 404-Seite);
  Accessibility-Basics (Skip-Link, ARIA); datenschutzkonforme Metriken
  (`app:metrics:report`); Dependency-Management-Doku
  (`docs/DEPENDENCY_MANAGEMENT.md`); Monitoring-Vorgehen dokumentiert
  (`docs/MONITORING.md`).

Weiterhin offen (Betreiber, nicht automatisierbar): Feed-/Conversion-Import
(H-2/H-7), weitere Adapter nach Verifikation, Monitoring-Entscheidung
(GlitchTip vs. SaaS), qualitativ geprüfte Live-Destination, Restore-Echtest
(H-5), rechtliche Endprüfung (H-3). Tailwind/Stimulus bleibt bewusst P2
nach stabilem Release-Kandidaten (eigener PR mit visuellem Review).

## Umsetzungsstand (Update 2026-11-28)

Abgeschlossene Phase (nach P0-Umsetzung aus PR #3):

- **Affiliate-System produktionsreif erweitert** (Teil B/C des Umsetzungsauftrags):
  - Status-Lifecycle `not_started…active/paused/rejected/error` mit validierten Übergängen, Audit-Log (`src/Affiliate/PartnerStatus.php`, `src/Affiliate/PartnerStatusService.php`, `src/Entity/AffiliateAuditLog.php`).
  - Adapterarchitektur (`src/Affiliate/Contract/`) mit implementiertem Travelpayouts-Adapter gegen die offizielle Links-API (verifiziert 2026-11-28), generischem Template-Builder und manuellem Fallback.
  - Automatische Affiliate-Linkgenerierung deterministisch/idempotent mit Host-Allowlist, HTTPS- und CRLF-Prüfung (`src/Affiliate/AffiliateLinkGenerator.php`, `AffiliateUrlGuard.php`).
  - Verschlüsselte Credential-Speicherung AES-256-GCM, Fail-closed (`src/Affiliate/Security/`), Schlüssel `AFFILIATE_ENCRYPTION_KEY` außerhalb der DB.
  - Admin-Bereich `/admin/affiliate` mit Onboarding-Assistent, Credentials-Eingabe, Verbindungstest, Testlink, Aktivierung, Angebotsverwaltung, Klick-Statistik, Audit-Log (`src/Controller/Admin/AffiliateAdminController.php`, `templates/admin/affiliate/`).
  - Partnerdokumentation `docs/AFFILIATE_PARTNERS.md` (neu), Migration `Version20260201120000` (bestehende Partner/Offers bleiben erhalten, alter Bestand erhält Modus `manual`).
- **P1.1 Messenger-Worker**: `failed`-Transport konfiguriert, Worker-Service in `compose.yaml` (`messenger:consume async --time-limit`), `messenger_messages` wird über Migration angelegt; `symfony/doctrine-messenger` ergänzt.
- **Tests**: 101 PHPUnit-Tests grün (u. a. neue Unit-Tests für Builder/Krypto/Status/Redirect mit HTTP-Mocks und Functional-Tests für Admin-Onboarding, Credentials-Verschlüsselung, Redirect/Tracking, Rechteprüfung); PHPStan Level 9 grün; `composer audit` ohne Advisories.
- **Offen (nicht automatisiert prüfbar hier)**: Restore-Test Produktionsbackup, E2E-Browsertests (keine Browser-Runtime in der Sandbox), Live-Verifikation der Partner-API mit echten Credentials, rechtliche Endprüfung, PostgreSQL-Migrationstest gegen bestehende Datenbank (CI prüft leere DB).
- **Planungsdokumente ergänzt (Update 2026-11-28, zweiter Stand):**
  - Der verbindliche Implementierungsauftrag (Release-Finalisierung und automatisiertes Affiliate-System) ist als `docs/IMPLEMENTIERUNGSAUFTRAG.md` im Repository hinterlegt.
  - `docs/AI_AGENT_TASKPLAN.md` ist die priorisierte Arbeitsliste des Coding-Agenten (AP-1 bis AP-12 mit Abnahmekriterien).
  - `docs/FINAL_TASKS_HUMAN.md` bündelt alle Aufgaben, die ausschließlich der Betreiber (Hume) erledigt: Partner-Registrierung und Freigaben, Zugangsdaten, Produktionsgeheimnisse, rechtliche Endprüfung, Backup-/Restore-Echtest, Release-GO.

> **Wichtiger Prüfhinweis:** Dieses Dokument basiert auf dem Inhalt des bereitgestellten ZIP-Snapshots. Es wurden Dateien, Konfigurationen, Routen, Templates, Abhängigkeiten und vorhandene Tests statisch geprüft. Die Anwendung wurde in dieser Prüfung nicht installiert, gestartet oder deployt. CI, PHPUnit, PHPStan, Composer Audit und ein echter Produktionsstart müssen deshalb zusätzlich ausgeführt werden. Ein als „vorhanden“ beschriebener Test bedeutet nicht, dass er in dieser Prüfung erfolgreich ausgeführt wurde.

## Zuordnung zum Implementierungsauftrag (Update 2026-11-28)

| Vorgabe | Thema | Referenz hier | Status |
|---|---|---|---|
| § 3 | Audit als verbindliche Arbeitsliste | Gesamtdokument | wird fortlaufend synchron gehalten |
| § 4 | Produktion, Infrastruktur, Messenger | P0.1, P0.2, P1.1, P2.1–P2.3 | Kern umgesetzt; offen: Deployment-Check, Startverhalten bei DB-Ausfall, Retry-/Idempotenz-/Überwachungspunkte, Monitoring, Backup/Restore-Test |
| § 5 | Datenbank und Datenbestand | P0.4, P1.2, P1.3 | Migrationen umgesetzt; Importweg und redaktioneller Admin umgesetzt (PR #5); offen: Bestandsmigration-Test, PostgreSQL-Integrationstests, produktiver Initialdatenbestand |
| § 6 | Reiseplanung und KI-Qualität | P1.4, P1.5 | DTO-/Fallback-Validierung umgesetzt; offen: KI-Nutzungs-/Kostenerfassung, Validator-Erweiterungen, Evaluierungsfälle |
| § 7 | Konten, Datenschutz, Sicherheit | P0.5–P0.7, P1.6–P1.8, P0.8 | Kern umgesetzt; offen: Rate Limiting Login/Registrierung, Konto-Funktionen, Log-Retention, Endprüfung Rechtstexte (Betreiber) |
| § 8 | Frontend und End-to-End | P0.3, P1.9, P1.11, P2.6 | Assets ausgeliefert; offen: Tailwind/Stimulus (P2), Karten-Entscheidung, E2E-Tests, Accessibility-Check |
| § 9–§ 17 | Affiliate-System | P1.10, Abschnitt „Umsetzungsstand“ | weitgehend umgesetzt (Statusmodell, Partnerkatalog, Onboarding, Credentials, Admin, Adapter Travelpayouts, Redirect/Tracking); offen: Dublettenprüfung, Link-Health-Check, Feed-Import, Conversion-Import, Reisezeitraum/Saison, weitere Adapter |
| § 18–§ 19 | Partnerkatalog, keine unerlaubte Automatisierung | `docs/AFFILIATE_PARTNERS.md` | 8 Kandidaten dokumentiert; nur Travelpayouts adapterseitig implementiert; kein Partner live bestätigt |
| § 20 | Tests | Abschnitt „Umsetzungsstand“ | 101 PHPUnit-Tests grün (HTTP-Mocks); E2E offen |
| § 21 | Migration und Rückwärtskompatibilität | `Version20260201120000` | umgesetzt: Bestand erhalten, Altangebote erhalten Modus `manual` |
| § 22 | Dokumentation | alle Projektdokumente | mit diesem Update erfolgt |
| § 23 | Abschlussbericht | Abschnitt 9 (Release-Entscheidung) | ausstehend bis Abschluss der offenen P0/P1-Punkte |

Arbeitsliste des Coding-Agenten: `docs/AI_AGENT_TASKPLAN.md` (AP-1 bis AP-12). Manuelle Aufgaben des Betreibers: `docs/FINAL_TASKS_HUMAN.md` (H-1 bis H-7).

## Premium-Billing (Update Umsetzung PB-1 bis PB-9)

Vollständige Umsetzung des Umsetzungsplans `docs/UMSETZUNGSPLAN_PREMIUM_BILLING.md`:

- **PB-1 Fundament:** Pakete `mollie/mollie-api-php` ^3.9 und `dompdf/dompdf` ^3.1 (Composer-Audit ohne Advisories), Env-Parameter (`MOLLIE_API_KEY`, `MOLLIE_TESTMODE`, `PREMIUM_*`, `BILLING_*`), `security.yaml` (Webhook öffentlich, Premium-Bereich `ROLE_USER`), Deploy-Workflow um Mollie-Secrets ergänzt.
- **PB-2 Datenmodell:** `Plan`, `Subscription`, `Invoice`, `User.mollieCustomerId`; Migration `Version20260601120000`; idempotente Plan-Fixtures via `app:fixtures:load`; Bestandsmigrationstest um Premium-Schema erweitert.
- **PB-3 MollieService-Port:** `App\Billing\MollieSdkGateway` (offizielles SDK, Datenminimierung: Name, E-Mail, userId als Metadatum) hinter `MollieClientInterface`; `MollieClientMock` (GastroOS-Muster) im Test-Env gebunden; `MollieService` ohne Mandantenkontext.
- **PB-4 Tarif-/Checkout-Seiten:** `/pricing` (öffentlich, Endpreise, Paragraf-19-Hinweis, Links auf Rechtstexte), Checkout mit beiden Pflicht-Checkboxen (serverseitig validiert), `/premium/status`.
- **PB-5 Webhook/Aktivierung:** `POST /billing/webhook` (öffentlich, rate-limitiert, Zahlung ausschließlich per API verifiziert, Betragsprüfung, Idempotenz über eindeutige `paymentId` am Beleg); doppelte Zustellung aktiviert genau einmal; Willkommens-Mail nur bei erster Zahlung; fehlgeschlagene Zahlung: `past_due`, Nutzer-Mail, Betreiber-Alarm (MONITORING.md).
- **PB-6 Feature-Gates:** `PremiumService` (canceled behält Premium bis `nextBillingDate`); KI-Limit Premium 100/Tag je Konto, Free unverändert 10/Tag je IP; Free-Tier max. 3 gespeicherte Reisen; Companion 20/Tag (Premium unbegrenzt); PDF-Export (`TripExportService`, dompdf) und Budget-Tagessummen nur mit Premium.
- **PB-7 Kündigung/Belege:** Kündigungsbutton mit Bestätigungsseite und Restlaufzeit, Bestätigungsmail; fortlaufende Belegnummern (`YT-JJJJJ-0001`); Beleg-PDF mit Pflichtangaben nach Paragraf 14 UStG inkl. Paragraf-19-Hinweis; solange `BILLING_TAX_NUMBER` ungesetzt, zeigt der Beleg einen sichtbaren Platzhalter (Livegang-Blocker, PB-H-4).
- **PB-8 Betrieb:** `app:billing:sync` täglich (Cron wie `app:planning-sessions:purge`), MONITORING.md um Billing-Sync und failed-payment-Alarm ergänzt.
- **PB-9 Abnahme:** PHPUnit grün (196 Tests, inkl. 18 neuer Premium-Tests gegen SQLite; Bestandsmigrationstest im PostgreSQL-Job), PHPStan Level 9 ohne Fehler, Composer-Audit ohne Advisories, Twig lint OK; E2E-Spec `tests/e2e/specs/premium.spec.ts` für `/pricing` und Checkout-Pflichtfelder.

**GO-Kriterien für den Premium-Livegang (alle manuell, Betreiber):**

1. PB-H-1: Mollie-Website-Profil und API-Key als Secret hinterlegt.
2. PB-H-2: vollständiger Probeablauf im Testmodus (Testzahlung, Webhook, Beleg, Kündigung).
3. PB-H-3: Rechtstexte-Erweiterung (AGB-Premium, Widerruf, DSE-Zahlungsdaten, Preisangaben, Belegangaben) fachkundig geprüft.
4. PB-H-4: Preise final in Env gesetzt; `BILLING_TAX_NUMBER`/`BILLING_OPERATOR_*` gesetzt (kein Platzhalter live).
5. PB-H-6: Doppel-Webhook, Beleginhalt, Kündigung mit Restlaufzeit, failed-Zahlung, Logs ohne Überschüsse geprüft.

## Release-Prüfung (Update 2026-11-28, dritter Stand)

Statische Verifikation des Repository-Stands auf `main` (inkl. PR #5, `7b61327`); jeder Punkt wurde gegen den Code geprüft.

**Neu umgesetzt (PR #5):**

- Automatischer Destination-Aufbau: GeoNames-Basisimport (CC BY 4.0, `DataSource`-Herkunft, idempotente Upserts, Messenger-Batches, `app:geo:import`), Overpass-/OSM-Anreicherung (ODbL, `app:destination:enrich`), Destination-Manager `/admin/destinations` (Suche, Import-/Anreicherungsläufe, Retry, Duplikate-Merge, CSV-Import/-Export), Freitext-Destinationssuche im Wizard, Affiliate-Matching für Unterkünfte (`AccommodationOfferMatcher`), Migration `Version20260301120000`.
- CI: PostgreSQL-Service, Doctrine-Migrationen und Schema-Validierung, Composer-Audit, PHPStan Level 9, PHPUnit (SQLite).

**Verifiziert offen (jeweils gegen den Code geprüft):**

- P1.6-Rest / AP-5: kein Rate Limiting für Login und Registrierung (`config/packages/security.yaml` enthält kein `login_throttling`).
- P1.7 / AP-6: kein `symfony/mailer` in `composer.json`, keine `MAILER_DSN` in `.env.example`; E-Mail-Verifikation, Passwort-Reset, Datenexport und Kontolöschung sind nicht implementiert. AP-6 erfordert zusätzlich eine Composer-Abhängigkeit samt Lockfile-Update.
- P1.11 / AP-9: keine Playwright- beziehungsweise sonstigen E2E-Tests (`tests/` enthält nur Unit und Functional).
- P0.1-Rest / AP-1: kein Deployment-Check (kein Command unter `src/Command`).
- P2.2-Rest / AP-2: keine Backup-/Restore-Skripte im Repository (kein `pg_dump`); PHPUnit läuft weiter gegen SQLite, PostgreSQL-Integrationstests offen.
- P1.4 / AP-3: keine `token_usage`- beziehungsweise Kostenerfassung.
- P1.5 / AP-4: Validator-Erweiterungen offen.
- P1.10-Rest / AP-8: Dublettenprüfung für Angebote, Reisezeitraum-/Saison-Feld, Link-Health-Check, Feed-/Conversion-Import nicht im Code.
- P2.1-Rest / AP-11: kein Monitoring/Fehlertracking (kein Sentry/GlitchTip).

**Einschätzung:** Weiterhin NO-GO gemäß Abschnitt 8. Die vier Betreiber-Aufgaben (Affiliate-Konten H-1/H-2, Rechtstexte H-3, Secrets H-4, VPS/Deployment H-5) sind zutreffend, aber nicht ausreichend. Minimal für GO: AP-5, AP-6, AP-1-Rest, AP-9 sowie Backup-/Restore-Skripte; AP-3 und AP-4 werden für einen sauberen MVP ebenfalls empfohlen. Der CI-Status der letzten Commits konnte über die API nicht abgefragt werden und ist vor der GO-Entscheidung auf der Actions-Seite zu prüfen.

---

# 1. Zusammenfassung des aktuellen Stands

## 1.1 Bereits vorhanden

Der Snapshot enthält bereits ein solides Grundgerüst:

- Symfony 7.4 und PHP 8.4 als Projektbasis
- Doctrine ORM und PostgreSQL-Konfiguration
- Twig-Templates und grundlegende Seitenstruktur
- Landingpage, Destination- und Place-Seiten
- Reiseplanungsformular mit serverseitiger Validierung
- anonyme Planungssitzung mit zufälligem 64-Zeichen-Token
- Symfony Messenger-Nachricht zur Reisegenerierung
- Symfony AI mit OpenAI-Plattform und deterministischem Fallback
- strukturierte DTOs für Reiseentwürfe
- Plausibilitätsprüfung für Zeitüberschneidungen und Distanzen
- Registrierung und Login
- TripVoter zur Prüfung des Reisebesitzes
- Reisen speichern und Aktivitäten hinzufügen/entfernen
- Travel Companion als kontextbezogene Fragefunktion
- Affiliate-Partner, Angebote, Host-Allowlist und Klicktracking
- PHPUnit-Unit- und Functional-Tests
- GitHub-Actions-Workflow mit Composer Audit, PHPStan und PHPUnit
- Architektur-, Sicherheits-, Datenbank- und Agent-Dokumentation

## 1.2 Noch nicht releasebereit

Die wichtigsten Lücken aus dem Snapshot:

1. **Produktionskonfiguration:** `.env` steht auf `APP_ENV=dev`; es gibt unsichere Default-Secrets und ein fest eingechecktes `.env.dev`.
2. **Docker/Apache-Routing:** Das Dockerfile konfiguriert Apache, aber im Snapshot fehlt eine erkennbare Symfony-Fallback-Konfiguration für beliebige Routen. Zusätzlich fehlt eine `.dockerignore`.
3. **Frontend-Assets:** Das Template lädt `/css/app.css`, die Datei liegt aber unter `assets/css/app.css`. Ein AssetMapper-/Build-Setup ist im Composer-Stand nicht vorhanden. Tailwind und Stimulus sind noch nicht integriert.
4. **Datenbank:** Es gibt keine Doctrine-Migrationen und keine Fixtures/Seed-Daten. Ein frisches Produktionssystem kann damit nicht reproduzierbar aufgebaut und mit Inhalten befüllt werden.
5. **CSRF:** Mehrere selbst geschriebene POST-Formulare für Reiseaktionen, Speichern und den Companion enthalten keinen erkennbaren CSRF-Token.
6. **Eingabevalidierung:** Manuelle POST-Parameter in der Reisebearbeitung und im Companion umgehen Symfony Form Types und deren Validator-Constraints.
7. **Datenschutz und Kontoverwaltung:** Datenexport, Kontolöschung, Retention für anonyme Planungen, E-Mail-Verifikation und Passwort-Reset fehlen laut Projektstatus.
8. **Betriebsfunktionen:** Rate Limiting, Monitoring, Backups/Restore, Health Checks und belastbare Worker-Konfiguration fehlen noch.
9. **Produktfunktionen:** Kartenansicht, Favoriten und Admin-/Redaktionsbereich sind noch nicht umgesetzt.
10. **KI-Betrieb:** KI-Kosten und tatsächliche Nutzung des KI-Generators beziehungsweise Fallbacks werden nicht ausreichend nachvollziehbar gespeichert.
11. **Release-Qualität:** Die vorhandenen Tests decken wichtige Backend-Flows ab, aber echte Browser-/E2E-Tests, Produktionsdatenbanktests und ein Deployment-Smoke-Test fehlen.

**Einschätzung:** Das Projekt ist ein funktionsfähiger Entwicklungsstand beziehungsweise MVP-Prototyp. Vor einem öffentlichen Launch müssen mindestens alle P0-Punkte und die für den tatsächlichen Releaseumfang relevanten P1-Punkte abgeschlossen sein.

---

# 2. P0 – Kritische Release-Blocker

Diese Punkte müssen vor einem öffentlichen Release erledigt sein.

## P0.1 Produktionsumgebung sicher konfigurieren

**Betroffene Dateien:**
- `.env`
- `.env.dev`
- `.env.test`
- `config/packages/framework.yaml`
- `Dockerfile`
- `.gitignore`

### Festgestellter Stand

- `.env` enthält `APP_ENV=dev`.
- `.env` enthält `APP_SECRET=changeme_in_production`.
- `config/packages/framework.yaml` besitzt zusätzlich einen Default `APP_SECRET: yourtrip`.
- `.env.dev` enthält einen fest eingecheckten Secret-Wert.
- Das Dockerfile kopiert mit `COPY . .` grundsätzlich auch Umgebungsdateien in das Image, solange sie nicht ausgeschlossen werden.
- Es ist keine verbindliche Produktionskonfiguration im Repository erkennbar.

### Umzusetzende Änderungen

- [x] `.env` auf nicht geheime, sichere Beispielwerte reduzieren oder als `.env.example` führen.
- [x] `.env.dev` aus dem Repository entfernen, wenn darin lokale Secrets enthalten sind; den vorhandenen Wert vorsorglich rotieren.
- [x] `.env.test` ausschließlich mit nicht produktiven Testwerten betreiben.
- [x] `APP_ENV=prod` und `APP_DEBUG=0` ausschließlich über die Produktionsumgebung setzen.
- [x] Einen kryptografisch zufälligen `APP_SECRET` ausschließlich als Deployment-Secret injizieren.
- [x] Keine produktiven Secrets in Git, Docker-Image, Build-Logs oder CI-Artefakten speichern.
- [x] `.dockerignore` hinzufügen und mindestens `.env*`, `!.env.example`, `.git`, `vendor`, `var`, `tests`, lokale IDE-Dateien und lokale Build-Artefakte ausschließen.
- [x] Produktionswerte für `DATABASE_URL`, `MESSENGER_TRANSPORT_DSN`, `OPENAI_API_KEY`, `APP_SECRET` und `DEFAULT_URI` verbindlich dokumentieren.
- [x] Sicherstellen, dass die Anwendung bei fehlendem oder unsicherem `APP_SECRET` nicht unbemerkt mit einem Default startet.
- [ ] Deployment-Check ergänzen, der `APP_ENV=prod`, `APP_DEBUG=0` und notwendige Secrets prüft. (`docs/AI_AGENT_TASKPLAN.md`, AP-1)

### Abnahmekriterien

- [ ] Das Produktionsimage enthält keine `.env`- oder `.env.dev`-Datei mit lokalen oder geheimen Werten.
- [ ] `bin/console about` zeigt in der Zielumgebung `prod`.
- [ ] Debug-Modus ist deaktiviert.
- [ ] Es gibt keine produktiven Default-Passwörter oder Default-Secrets.
- [ ] Secrets können ohne neuen Image-Build rotiert werden.

## P0.2 Apache-/Webserver-Routing im Docker-Image korrigieren

**Betroffene Dateien:**
- `Dockerfile`
- neu: Apache-VHost-Konfiguration oder passende Webserver-Konfiguration
- neu: `.dockerignore`

### Festgestellter Stand

Das Dockerfile basiert auf `php:8.4-apache`, aktiviert `rewrite` und setzt das Document Root auf `public`. Im ZIP ist jedoch keine `public/.htaccess` vorhanden. Ebenso ist keine eigene Apache-Konfiguration mit einer Symfony-Fallback-Regel erkennbar.

Damit ist nicht belegt, dass Routen wie `/destinations`, `/login`, `/plan/new` oder `/trips` im Container korrekt auf `public/index.php` geleitet werden.

### Umzusetzende Änderungen

- [x] Eine explizite Apache-Konfiguration mit `DocumentRoot /var/www/app/public` anlegen.
- [x] Für nicht vorhandene Dateien und Verzeichnisse einen Symfony-Front-Controller-Fallback auf `/index.php` konfigurieren, beispielsweise über `FallbackResource /index.php` oder eine äquivalente Rewrite-Regel.
- [x] Sicherstellen, dass Apache-Konfiguration und `AllowOverride` konsistent sind. Nicht gleichzeitig auf eine `.htaccess` vertrauen, die nicht vorhanden beziehungsweise nicht aktiviert ist.
- [x] Nur `public/` als Webroot erreichbar machen.
- [x] Zugriff auf `.env`, `composer.json`, `composer.lock`, `src/`, `config/`, `var/` und sonstige Projektdateien von außen verhindern.
- [x] Docker-Image mit produktiven Einstellungen bauen.
- [x] Container-Healthcheck ergänzen.
- [ ] Startverhalten bei nicht erreichbarer Datenbank sauber definieren. (`docs/AI_AGENT_TASKPLAN.md`, AP-1)

### Abnahmekriterien

- [ ] `/` liefert HTTP 200.
- [ ] `/destinations`, `/login`, `/register` und `/plan/new` liefern erwartete Antworten und keine Apache-404.
- [ ] Nicht vorhandene Routen liefern eine Symfony-404.
- [ ] Projektdateien außerhalb von `public/` sind nicht über HTTP erreichbar.

## P0.3 Frontend-Assets tatsächlich ausliefern

**Betroffene Dateien:**
- `composer.json`
- `composer.lock`
- `templates/base.html.twig`
- `assets/css/app.css`
- `docs/knowledge-base/setup-tailwind.md`
- CI-Workflow

### Festgestellter Stand

`base.html.twig` lädt:

`{{ asset('css/app.css') }}`

Die CSS-Datei liegt im Repository unter `assets/css/app.css`. Im Snapshot gibt es weder eine entsprechende `public/css/app.css` noch ein vollständig eingerichtetes AssetMapper-/Tailwind-Build-Setup. Der aktuelle Composer-Stand enthält keine erkennbare Tailwind-Bundle- oder Stimulus-Bundle-Abhängigkeit.

Die Dokumentation beschreibt Tailwind bereits, die Implementierung ist aber laut `feature-status.md` und `ROADMAP.md` noch offen.

### Umzusetzende Änderungen

- [x] Einen verbindlichen Asset-Weg auswählen: Symfony AssetMapper mit TailwindBundle oder ein anderer dokumentierter Build-Prozess.
- [ ] Tailwind CSS installieren und reproduzierbar konfigurieren. (bewusst P2, `docs/AI_AGENT_TASKPLAN.md`, AP-11)
- [ ] Design-Tokens aus dem bestehenden CSS in Tailwind übernehmen.
- [x] `templates/base.html.twig` auf den tatsächlich erzeugten Asset-Pfad umstellen.
- [ ] StimulusBundle und Stimulus-Controller integrieren, sobald interaktive Funktionen damit umgesetzt werden.
- [ ] Build-Schritt in GitHub Actions ergänzen.
- [ ] Produktionsbuild im Docker-Image beziehungsweise im Deployment erzeugen.
- [x] Prüfen, dass CSS und JavaScript mit korrekten Cache-Headern ausgeliefert werden.
- [x] Nicht verwendete oder doppelte CSS-Dateien entfernen.

### Abnahmekriterien

- [ ] CSS wird in Dev, Test soweit relevant und Prod korrekt ausgeliefert.
- [ ] Browser-Netzwerkansicht zeigt keine 404 für Stylesheets oder JavaScript.
- [ ] Tailwind-Klassen werden im Produktionsbuild nicht versehentlich entfernt.
- [ ] Der Build ist in CI reproduzierbar.

## P0.4 Doctrine-Migrationen einführen

**Betroffene Dateien:**
- `migrations/`
- `config/packages/doctrine_migrations.yaml`
- `composer.json`
- `README.md`
- CI-Workflow

### Festgestellter Stand

Der Ordner `migrations/` enthält nur `.gitkeep`. Die README empfiehlt aktuell `doctrine:schema:update --force`. Das ist für einen reproduzierbaren Produktionsbetrieb nicht ausreichend.

### Umzusetzende Änderungen

- [x] Initiale Doctrine-Migration aus dem aktuellen Entity-Modell erzeugen.
- [x] Migration gegen eine leere PostgreSQL-Datenbank testen.
- [ ] Migration gegen eine Datenbank mit vorherigem Release testen. (`docs/AI_AGENT_TASKPLAN.md`, AP-2)
- [x] Migrationen in CI ausführen.
- [x] `doctrine:schema:validate` in CI ergänzen.
- [x] `doctrine:schema:update --force` aus dem Produktions-README und aus dem regulären Releaseprozess entfernen.
- [x] Datenbankmigrationen als kontrollierten Deployment-Schritt ausführen.
- [x] Backup vor potenziell destruktiven Migrationen sicherstellen.
- [ ] Rollback- beziehungsweise Forward-Fix-Strategie dokumentieren. (AP-2)

### Abnahmekriterien

- [ ] Eine leere PostgreSQL-Datenbank kann ausschließlich über Migrationen aufgebaut werden.
- [ ] Migrationen laufen im Deployment reproduzierbar.
- [ ] Schema und Mapping sind konsistent.
- [ ] Keine produktive Schemaänderung erfordert manuelle SQL-Eingriffe ohne dokumentierten Grund.

## P0.5 CSRF-Schutz für alle zustandsändernden POST-Aktionen

**Betroffene Dateien:**
- `templates/plan/result.html.twig`
- `templates/trips/itinerary.html.twig`
- `templates/trips/show.html.twig`
- `src/Controller/PlanController.php`
- `src/Controller/TripController.php`
- `src/Controller/CompanionController.php`

### Festgestellter Stand

Symfony-CSRF ist global aktiviert und Symfony Forms schützen ihre Formulare standardmäßig. Mehrere manuell geschriebene POST-Formulare enthalten im Snapshot aber keinen sichtbaren CSRF-Token:

- Reiseentwurf speichern
- Aktivität hinzufügen
- Aktivität löschen
- Companion-Frage absenden

Die globale CSRF-Aktivierung ergänzt nicht automatisch Tokens in beliebige HTML-Formulare.

### Umzusetzende Änderungen

- [x] Für jede zustandsändernde POST-Aktion einen eigenen CSRF-Token erzeugen.
- [x] Token im jeweiligen Formular als Hidden Field ausgeben.
- [x] Token im Controller vor der Aktion validieren.
- [x] Bei ungültigem Token die Aktion mit HTTP 403 abbrechen.
- [x] Logout als CSRF-geschützte POST-Aktion gestalten und den Navigationslink entsprechend ändern.
- [x] HTTP-Methoden für jede Route explizit festlegen.
- [x] Tests für fehlenden und ungültigen CSRF-Token ergänzen.

### Abnahmekriterien

- [ ] Alle zustandsändernden Aktionen funktionieren mit gültigem Token.
- [ ] Fehlende oder ungültige Tokens führen zu HTTP 403.
- [ ] Kein mutierender Endpunkt ist unbeabsichtigt per GET erreichbar.

## P0.6 Manuelle Eingaben serverseitig validieren

**Betroffene Dateien:**
- `src/Controller/TripController.php`
- `src/Controller/CompanionController.php`
- neue Form Types/DTOs für Activity und Companion
- passende Tests

### Festgestellter Stand

`TripController::addActivity()` liest Titel, Tag, Startzeit und Dauer direkt aus Request-Parametern. Es gibt dort keine vollständige Validierung über Symfony Form Types beziehungsweise einen dedizierten Input-DTO.

`CompanionController::ask()` liest die Frage direkt aus dem Request. Eine maximale Länge und ein Rate Limit sind im Controller nicht erkennbar.

### Umzusetzende Änderungen

- [x] Für das Hinzufügen einer Aktivität einen `TripActivityInput`-DTO oder Symfony Form Type einführen.
- [x] Titel verpflichtend und mit einer sinnvollen Maximallänge validieren.
- [x] `dayIndex` auf einen gültigen Bereich und auf tatsächlich erlaubte Reisetage begrenzen.
- [x] `startMinutes` auf `0..1439` begrenzen.
- [x] `durationMinutes` auf einen fachlich sinnvollen Bereich begrenzen.
- [x] Sicherstellen, dass das Aktivitätsende innerhalb des zulässigen Tages liegt.
- [ ] Doppelte oder widersprüchliche Aktivitäten fachlich behandeln. (`docs/AI_AGENT_TASKPLAN.md`, AP-4)
- [x] Companion-Fragen auf Mindest- und Maximallänge begrenzen.
- [x] Leere, überlange und unerwartete Parameter sauber ablehnen.
- [x] Fehler verständlich anzeigen, ohne interne Exceptions preiszugeben.

### Abnahmekriterien

- [ ] Manipulierte Requests können keine ungültigen Tages- oder Zeitwerte persistieren.
- [ ] Überlange Eingaben werden abgelehnt.
- [ ] Alle Validierungsregeln besitzen Tests.

## P0.7 Anonyme Planungssitzungen und Speichern absichern

**Betroffene Dateien:**
- `src/Controller/PlanController.php`
- `src/Entity/TripPlanningSession.php`
- `src/Handler/GenerateTripHandler.php`
- `templates/plan/result.html.twig`
- `src/Repository/TripPlanningSessionRepository.php`

### Festgestellter Stand

Die Planungssitzung nutzt ein zufälliges Token mit 64 Hex-Zeichen. Ergebnis- und Statusroute sind über dieses Token erreichbar. Das ist als Bearer-Capability grundsätzlich sinnvoll, benötigt aber Ablauf- und Zugriffsschutz.

Im Ergebnis-Template wird anonymen Nutzern ein POST-Button zum Speichern angezeigt. Die Route `/plan/{token}/save` ist laut `security.yaml` jedoch auf `ROLE_USER` beschränkt. Der anonyme Button führt daher nicht zu einem erfolgreichen Speichervorgang.

### Umzusetzende Änderungen

- [x] Den anonymen Speichern-Button entfernen oder durch einen klaren Registrierungs-/Login-Flow ersetzen.
- [ ] Token und Planungssitzung nach erfolgreichem Login wieder aufnehmen.
- [x] Erst nach erfolgreicher Authentifizierung und CSRF-Prüfung die Reise dem Nutzer zuordnen.
- [x] Sicherstellen, dass eine bereits einem Konto zugeordnete Reise nicht von einem anderen Konto übernommen werden kann.
- [x] Ablaufzeit (`expiresAt`) für anonyme Planungssitzungen ergänzen.
- [x] Abgelaufene Sitzungen und zugehörige nicht gespeicherte Entwürfe automatisiert löschen.
- [x] Token in Logs, Analytics und Fehlermeldungen niemals vollständig protokollieren.
- [x] Für tokenbasierte Ergebnis- und Statusseiten `Cache-Control: no-store` und passende `Referrer-Policy` prüfen.
- [ ] Nach Speicherung beziehungsweise Abschluss Token-Zugriff angemessen einschränken oder widerrufbar machen.
- [x] Idempotenz der `GenerateTripMessage`-Verarbeitung sicherstellen und Race Conditions testen.

### Abnahmekriterien

- [ ] Anonyme Nutzer sehen einen funktionierenden Registrierungs-/Login-Weg.
- [ ] Eine Reise kann nur einmal und nur einem berechtigten Konto zugeordnet werden.
- [ ] Abgelaufene Tokens funktionieren nicht mehr.
- [ ] Fremde Nutzer können eine gespeicherte Reise nicht übernehmen oder einsehen.
- [ ] Doppelte Messenger-Zustellung erzeugt keine doppelten Reisen.

## P0.8 Rechtliche Platzhalter vor Livegang ersetzen

**Betroffene Dateien:**
- `templates/legal/index.html.twig`
- `templates/base.html.twig`
- gegebenenfalls neue Legal-Templates

### Festgestellter Stand (Update 2026-11-28)

Die Legal-Seite beschreibt inzwischen die tatsächlichen Datenflüsse (Reiseplanung, KI-Verarbeitung über OpenAI, Nutzerkonto, Affiliate-Kennzeichnung, Hosting/Logs, Speicherfristen, Rechtsgrundlagen) und referenziert § 5 DDG statt der früheren TMG-Referenz. Verbleibend: Betreiberangaben im Impressum (Firmierung, Anschrift, Kontakt, USt-IdNr.), ein veröffentlichter Kontaktweg für Datenschutzanfragen und die fachkundige Endprüfung vor Livegang – alles Aufgaben des Betreibers (`docs/FINAL_TASKS_HUMAN.md`, H-3). Aussagen über Kontolöschung und Datenexport dürfen erst mit Umsetzung der Konto-Funktionen (`docs/AI_AGENT_TASKPLAN.md`, AP-6) veröffentlicht werden.

### Umzusetzende Änderungen

- [ ] Vollständiges Impressum mit korrekten Anbieterangaben erstellen. (Betreiberangaben, `docs/FINAL_TASKS_HUMAN.md`, H-3)
- [ ] Datenschutzerklärung mit tatsächlichen Datenflüssen und eingesetzten Dienstleistern erstellen.
- [ ] OpenAI-/KI-Verarbeitung, Hosting, Datenbank, Logs, E-Mail-Dienst und Affiliate-Partner berücksichtigen.
- [ ] Rechtsgrundlagen, Speicherfristen, Empfänger und Drittlandtransfers prüfen.
- [ ] Affiliate-Kennzeichnung an konkreten Angebotsstellen sichtbar integrieren.
- [ ] Cookie-/Tracking-Konzept anhand tatsächlich verwendeter Technologien festlegen.
- [ ] Kontaktmöglichkeit für Datenschutzanfragen bereitstellen.
- [ ] Rechtstexte fachkundig prüfen lassen. (H-3)
- [ ] Aussagen über Datenlöschung und Retention erst veröffentlichen, wenn sie technisch umgesetzt und getestet sind.

### Abnahmekriterien

- [ ] Keine Platzhalter oder internen Hinweise stehen mehr auf öffentlichen Rechtsseiten.
- [ ] Rechtstexte stimmen mit dem realen technischen Verhalten überein.
- [ ] Affiliate-Angebote sind unmittelbar am Angebot erkennbar gekennzeichnet.

---

# 3. P1 – Vor öffentlicher Veröffentlichung erforderlich

## P1.1 Produktions-Messenger und Worker einrichten

**Betroffene Dateien:**
- `config/packages/messenger.yaml`
- `compose.yaml`
- `Dockerfile`
- Deployment-Konfiguration
- `src/Handler/GenerateTripHandler.php`

### Aufgaben

- [x] Einen produktionsfähigen Messenger-Transport festlegen (Doctrine-Transport, `doctrine://default?auto_setup=0`; Tabellen via Migration).
- [x] Transport nicht versehentlich auf `sync://` betreiben (Prod-Wert nur über Deployment-Umgebung; `.env` Dev-Default mit Hinweis).
- [x] Worker als eigenen Prozess/Container betreiben (`compose.yaml`, Service `worker`).
- [x] Worker mit begrenzter Laufzeit und kontrolliertem Neustart konfigurieren (`--time-limit=3600 --limit=100`, `messenger:stop-workers`).
- [ ] Retry-Strategie mit Backoff festlegen (Symfony-Defaults aktiv; bewusste Konfiguration offen). (`docs/AI_AGENT_TASKPLAN.md`, AP-11)
- [x] Failed-Message-Queue aktivieren und dokumentieren (`failure_transport: failed`, README).
- [ ] Idempotenz und doppelte Zustellung testen. (AP-11)
- [ ] Queue-Länge, Jobdauer und Fehlerquote überwachen. (AP-11)
- [ ] Worker-Deployment und Worker-Neustart nach Release automatisieren. (AP-11)

### Abnahme

- [ ] Eine Reise wird asynchron erstellt.
- [ ] HTTP-Requests warten nicht auf die vollständige KI-Antwort.
- [ ] Worker-Ausfall führt nicht zu verlorenen oder dauerhaft hängenden Planungen.
- [ ] Fehlgeschlagene Nachrichten können nachvollziehbar erneut verarbeitet werden.

## P1.2 PostgreSQL als echte Produktionsdatenbank testen

### Aufgaben

- [x] CI um PostgreSQL-Service ergänzen. (Service aktiv, siehe P2.3 und README)
- [ ] Integrationstests gegen dieselbe Hauptdatenbanktechnologie wie in Produktion ausführen. (`docs/AI_AGENT_TASKPLAN.md`, AP-2)
- [ ] SQLite-Tests behalten, wo sie sinnvoll und schnell sind.
- [ ] PostgreSQL-spezifische Constraints, JSON-Felder, Indizes und Transaktionen prüfen.
- [ ] Verbindungs- und Pool-Konfiguration für die Hostingumgebung festlegen.
- [ ] Datenbank-Backup und Restore testen. (Restore-Echtest: Betreiber, `docs/FINAL_TASKS_HUMAN.md`, H-5)

### Abnahme

- [ ] Migrationen und zentrale Repository-Tests laufen gegen PostgreSQL.
- [ ] Es gibt keine ausschließlich durch SQLite verdeckten Fehler.
- [ ] Ein Backup kann in einer getrennten Umgebung erfolgreich wiederhergestellt werden.

## P1.3 Initialdaten und redaktionelle Pflege ermöglichen

**Betroffene Bereiche:**
- `Destination`
- `Place`
- `AffiliatePartner`
- `AffiliateOffer`
- Admin-/Redaktionsbereich
- neue Fixtures oder Import-Kommandos

### Festgestellter Stand

Im Snapshot sind keine Fixtures oder Seed-Dateien vorhanden. Ein Admin-Controller beziehungsweise ein redaktioneller Verwaltungsbereich ist als geplant markiert.

Ohne veröffentlichte Destinationen und Places ist die Reiseplanung für neue Nutzer nicht sinnvoll nutzbar. Ohne gepflegte Partner und Angebote ist die Affiliate-Monetarisierung nicht startfähig.

### Aufgaben

- [ ] Reproduzierbare Fixtures für lokale Entwicklung und Tests erstellen.
- [x] Einen sicheren Importweg für echte Destinationen und Places definieren. (umgesetzt: `app:geo:import`, `app:destination:enrich`, Admin-Import; PR #5)
- [ ] Einen produktiven Initialdatenbestand aufbauen.
- [x] Datenquellen, Lizenz und Aktualisierungsdatum pro Datensatz dokumentieren. (`DataSource`-Zuordnung, `lastSyncedAt`/`lastEnrichedAt`; GeoNames CC BY 4.0, OSM ODbL)
- [ ] Admin-Authentifizierung und `ROLE_ADMIN`-Zuweisung sicher regeln.
- [x] Destinationen und Places im Admin pflegen, veröffentlichen und deaktivieren können. (`/admin/destinations`, PR #5)
- [x] Affiliate-Partner und Angebote verwalten können. (umgesetzt: `/admin/affiliate`)
- [ ] Vor Veröffentlichung mindestens eine vollständige, qualitativ geprüfte Destination mit ausreichend Places bereitstellen.
- [ ] Definieren, wie veraltete, unvollständige oder nicht mehr verfügbare Orte behandelt werden.

AP-10 ist mit PR #5 weitgehend umgesetzt (Importweg, Anreicherung, Admin-Manager, Datenherkunft). Offen: produktiver Initialdatenbestand und qualitativ geprüfte Inhalte vor Veröffentlichung.

### Abnahme

- [ ] Frische Umgebung kann mit einem dokumentierten Prozess befüllt werden.
- [ ] Admin kann Inhalte pflegen, ohne Datenbankzugriff zu benötigen.
- [ ] Öffentliche Seiten zeigen keine leeren oder fehlerhaften Platzhalterdaten.

## P1.4 KI-Fehlerverhalten und Kostenkontrolle produktionsfähig machen

**Betroffene Dateien:**
- `src/Service/Planning/TripPlanningService.php`
- `src/Service/Planning/AiTripDraftGenerator.php`
- `src/Handler/GenerateTripHandler.php`
- `src/AI/AiTripPlannerAgent.php`
- `src/AI/AiCompanionAgent.php`
- `config/packages/ai.yaml`

### Festgestellter Stand

Der Planungsservice nutzt bei einem Fehler einen deterministischen Fallback. Das ist eine gute Verfügbarkeitsstrategie. Der Handler speichert im aktuellen Stand aber nicht sichtbar, ob tatsächlich KI oder Fallback verwendet wurde. Eine belastbare Token-/Kostenprotokollierung ist laut Roadmap noch offen.

Die Symfony-AI-Pakete im Lockfile stehen auf `v1.0.0-BETA1`. `minimum-stability` ist in `composer.json` global auf `beta` gesetzt.

### Aufgaben

- [ ] Prüfen, ob zum Releasezeitpunkt stabile kompatible Symfony-AI-Versionen verfügbar sind.
- [ ] Falls Beta-Versionen erforderlich bleiben: bewusste Freigabe, feste Lockfile-Versionen und dokumentierte Upgrade-/Rollback-Strategie.
- [ ] `minimum-stability: beta` nicht unnötig global offenlassen; Stabilitätsanforderung und explizite Ausnahmen bewusst konfigurieren.
- [ ] `usedAi`, Provider, Modell, Promptversion und Ergebnisstatus persistieren.
- [ ] Tokenverbrauch und geschätzte Kosten je Ausführung speichern, soweit der Provider diese Daten liefert.
- [ ] Maximale Token, Laufzeit, Wiederholungen und Kosten pro Nutzer/Zeitraum begrenzen.
- [ ] Rate Limits für Planungs- und Companion-Aufrufe einführen.
- [ ] Fehlerlogs dürfen keine API-Schlüssel, Prompts mit unnötigen personenbezogenen Daten oder vollständigen Request-Inhalte offenlegen.
- [ ] Fallback-Ausgaben in der UI transparent von KI-generierten Ergebnissen unterscheiden.
- [ ] KI-Ausgaben weiterhin strukturell und fachlich validieren.
- [ ] Regressionstestfälle für fehlerhafte JSON-Ausgaben, Timeouts, Provider-Ausfall und leere Place-Daten ergänzen.

### Abnahme

- [ ] KI-Ausfall erzeugt einen kontrollierten Zustand statt einer unklaren Erfolgsmeldung.
- [ ] Nutzer erkennen, ob ein Ergebnis KI-generiert oder aus dem Fallback erstellt wurde.
- [ ] Kosten und Fehlerraten können ausgewertet werden.
- [ ] Unbegrenzte KI-Aufrufe sind nicht möglich.

## P1.5 Reiseplan-Validierung fachlich vervollständigen

**Betroffene Dateien:**
- `src/Service/Planning/TripDraftValidator.php`
- `src/Service/Planning/AiTripDraftGenerator.php`
- `src/Dto/TripDraft.php`
- `src/Dto/TripDraftDay.php`
- `src/Dto/TripDraftActivity.php`
- Unit-Tests

### Aktueller Umfang

Der Validator prüft bereits doppelte Tagesindizes, leere Tage, ungewöhnlich viele Aktivitäten, Zeitüberschneidungen und heuristische Distanzen.

### Ergänzende Aufgaben

- [ ] Prüfen, ob Anzahl und Indizes der Tage zum angefragten Reisezeitraum passen.
- [ ] Doppelte Aktivitäten beziehungsweise unplausible Wiederholungen erkennen.
- [ ] Startzeit, Dauer und Endzeit jeder Aktivität strikt validieren.
- [ ] Negative Kosten und ungültige Place-Referenzen ablehnen.
- [ ] Sicherstellen, dass alle Place-Slugs aus dem bereitgestellten Datenbestand stammen.
- [ ] Unbekannte Places nicht stillschweigend als gültige Ortszuordnung behandeln.
- [ ] Budgetsumme und Budgetüberschreitung konsistent berechnen.
- [ ] Mobilitätsart bei der Reisezeitberechnung berücksichtigen oder die Berechnung ausdrücklich als grobe Schätzung kennzeichnen.
- [ ] Luftlinienentfernung nicht als echte Fahrstrecke oder bestätigte Fahrzeit darstellen.
- [ ] Bei fehlenden Geodaten Warnungen ausgeben, statt eine scheinbar präzise Route zu behaupten.
- [ ] Feste Evaluierungsfälle für Familienreisen, Rundreisen, kurze Aufenthalte und knappe Budgets pflegen.

### Abnahme

- [ ] Ungültige KI-Drafts werden nicht ungeprüft persistiert.
- [ ] Warnungen sind für Nutzer verständlich.
- [ ] Keine nicht vorhandene Place-Referenz wird als verifiziert dargestellt.

## P1.6 Rate Limiting und Missbrauchsschutz ergänzen

### Aufgaben

- [ ] Rate Limiting für Login und Registrierung einführen.
- [ ] Rate Limiting für Reiseplanung und Companion einführen.
- [ ] Anonyme Planungssitzungen pro IP-/Session-Kontext begrenzen, ohne unnötige personenbezogene Daten dauerhaft zu speichern.
- [ ] Schutz vor automatisiertem Massenversand beziehungsweise massenhafter KI-Nutzung ergänzen.
- [ ] Limits und Fehlermeldungen dokumentieren.
- [ ] Bei Reverse Proxy die vertrauenswürdigen Proxy-Adressen korrekt konfigurieren.
- [ ] Keine ungeprüften `X-Forwarded-For`-Header als echte Client-IP behandeln.

Hinweis (Stand 2026-11-28): Plan-Wizard, Companion und Affiliate-Redirect sind bereits cache-basiert rate-limitiert (Redirect: 60 Anfragen/Stunde). Offen sind Login und Registrierung (`docs/AI_AGENT_TASKPLAN.md`, AP-5).

### Abnahme

- [ ] Missbrauch kann Kosten und Ressourcen nicht unbegrenzt erhöhen.
- [ ] Normale Nutzer werden durch die Limits nicht unverhältnismäßig blockiert.

## P1.7 Benutzerkonto vervollständigen

### Aufgaben

- [ ] E-Mail-Verifikation integrieren.
- [ ] Passwort-Reset mit zeitlich begrenztem Einmal-Token integrieren.
- [ ] E-Mail-Änderung sicher bestätigen.
- [ ] Kontolöschung mit erneuter Authentifizierung beziehungsweise geeigneter Bestätigung umsetzen.
- [ ] Datenexport bereitstellen.
- [ ] Nutzerbezogene Daten und zugehörige Planungen beim Löschprozess korrekt behandeln.
- [ ] Regeln für Löschung und gesetzliche Aufbewahrung dokumentieren.
- [ ] Login-/Registrierungsfehler ohne unnötige Offenlegung vorhandener E-Mail-Adressen behandeln.

### Abnahme

- [ ] Nutzer können Konto sicher verifizieren, wiederherstellen, exportieren und löschen.
- [ ] Löschvorgänge berücksichtigen abhängige Daten und rechtliche Aufbewahrungspflichten.

## P1.8 Anonyme Sitzungen und personenbezogene Daten automatisch bereinigen

### Aufgaben

- [x] Retention-Zeitraum für anonyme Planungssitzungen festlegen.
- [x] Messenger-/Console-Command für Bereinigung implementieren.
- [x] Nicht gespeicherte Entwürfe nach Ablauf löschen.
- [ ] Logs und Analytics mit eigenen Aufbewahrungsfristen versehen.
- [x] Löschung und Bereinigung in Tests absichern.
- [ ] Datenminimierung bei KI-Prompts und externen Anbietern dokumentieren.

### Abnahme

- [ ] Abgelaufene anonyme Daten werden automatisiert gelöscht.
- [ ] Der Löschprozess ist nachvollziehbar und wiederholbar.

## P1.9 Kartenansicht und Routing für den beworbenen Produktumfang

**Betroffene Bereiche:**
- `templates/trips/`
- `src/Service/Geo/DistanceCalculator.php`
- Frontend-Assets
- neue Karten-/Routing-Adapter

### Festgestellter Stand

Die Kartenansicht ist im Feature-Status als `planned` markiert. Es gibt einen `DistanceCalculator`, aber keine erkennbare MapLibre-Integration und keinen ausgewählten Karten-/Routinganbieter.

### Aufgaben

- [ ] Entscheiden, ob eine Kartenansicht Bestandteil des ersten öffentlichen Releases ist.
- [ ] Wenn ja: MapLibre und einen rechtlich/technisch geeigneten Tile-Anbieter integrieren.
- [ ] Geocoding- und Routinganbieter separat auswählen.
- [ ] Attribution und Nutzungsbedingungen umsetzen.
- [ ] Karte mit den Aktivitäten eines Tages synchronisieren.
- [ ] Mobile Bedienbarkeit und Ladeverhalten testen.
- [ ] Fehlerzustände bei nicht verfügbaren Karten-/Routingdiensten abfangen.
- [ ] Route und Fahrzeit nur dann als konkrete Werte anzeigen, wenn ein Routingdienst diese geliefert hat.
- [ ] Wenn Karten für Release 1 nicht zwingend sind, alle entsprechenden UI-Versprechen und Roadmap-Aussagen aus dem öffentlichen Launchumfang entfernen.

### Abnahme

- [ ] Kartenanbieter ist festgelegt und rechtlich geprüft.
- [ ] Karte funktioniert auf Desktop und Smartphone.
- [ ] Nutzer können Schätzungen von echten Routingdaten unterscheiden.

## P1.10 Affiliate-Funktionen vollständig nutzbar machen

### Aufgaben

- [x] Affiliate-Partner und Angebote im Admin pflegen können. (`/admin/affiliate`, `ROLE_ADMIN` + CSRF)
- [x] Angebote auf Aktivität, Gültigkeit und Ziel-URL prüfen. (`AffiliateOfferRepository::isAdvertised`, `AffiliateRedirectResolver`)
- [x] Abgelaufene oder deaktivierte Angebote aus öffentlichen Seiten entfernen. (`findAdvertisedForDestination`; 404 beim Redirect)
- [x] Affiliate-Kennzeichnung direkt am Angebot ergänzen. (Werbungs-/Partnerkennzeichnung, `rel="nofollow sponsored"`)
- [x] Redirect-Route explizit auf `GET` beschränken.
- [x] Host-Allowlist und HTTPS-Prüfung mit negativen Tests absichern. (`AffiliateRedirectResolverTest`, `AffiliateLinkGeneratorTest`)
- [x] Klicktracking gegen Bots und wiederholte Aufrufe angemessen behandeln. (Rate Limit 60/Stunde am Redirect; datensparsam ohne IP/Referrer)
- [x] Prüfen, ob Partner Sub-ID-/Tracking-Parameter verlangen. (Travelpayouts dokumentiert; je weiteren Partner beim Onboarding prüfen)
- [ ] Conversion-Import erst integrieren, wenn Partnerdaten und Nutzungsrechte vorliegen. (Report-Zugang durch Betreiber klären, `docs/FINAL_TASKS_HUMAN.md`, H-7)
- [x] Reporting für Klicks und, falls verfügbar, Provisionen bereitstellen. (Klick-Statistik im Admin; Provisionen erst mit Conversion-Import)

Offen aus dem Implementierungsauftrag (§ 14/§ 16, siehe `docs/AI_AGENT_TASKPLAN.md`, AP-8): Dublettenprüfung, optionales Reisezeitraum-/Saison-Feld, Link-Health-Check, Angebotsimport aus freigegebenen Feeds, Conversion-Import, weitere Adapter erst nach manueller Verifikation der Linkwerkzeuge durch den Betreiber.

### Abnahme

- [ ] Es können echte, geprüfte Partnerangebote veröffentlicht werden.
- [ ] Kein offener Redirect ist möglich.
- [ ] Affiliate-Hinweis ist verständlich und sichtbar.

## P1.11 Browser-/E2E-Tests aufbauen

### Aufgaben

- [ ] Playwright oder ein vergleichbares Browser-Testwerkzeug integrieren.
- [ ] Test gegen die produktionsnahe Docker-Konfiguration ermöglichen.
- [ ] Kernworkflow „Destination entdecken → Reise planen → Ergebnis sehen“ testen.
- [ ] Registrierung/Login und Reise speichern testen.
- [ ] Fremdzugriff auf Reisen testen.
- [ ] Aktivität hinzufügen/löschen inklusive CSRF testen.
- [ ] Companion inklusive Fehlerfall testen.
- [ ] Affiliate-Redirect testen.
- [ ] Responsive Darstellung auf typischen Viewports prüfen.
- [ ] JavaScript-Fehler und fehlende Assets im Browser-Test als Fehler behandeln.

### Abnahme

- [ ] Die wichtigsten Nutzerabläufe laufen automatisiert im echten Browser.
- [ ] Ein Release kann nicht allein aufgrund grüner Unit-Tests freigegeben werden.

---

# 4. P2 – Stabilität, Qualität und professioneller Produktbetrieb

## P2.1 Monitoring und Observability

- [ ] GlitchTip oder vergleichbaren Fehlertracking-Dienst integrieren.
- [ ] Keine Secrets oder unnötigen personenbezogenen Daten an Monitoring senden.
- [x] Health-Endpunkt für Webanwendung ergänzen.
- [x] Readiness-Check für Datenbank und erforderliche Infrastruktur ergänzen.
- [ ] Messenger-Queue und Failed-Queue überwachen.
- [ ] KI-Latenz, Fehlerquote und Kosten überwachen.
- [ ] Logs strukturiert und mit Correlation-ID ausgeben.
- [ ] Alarmierung für Ausfälle und stark steigende Fehlerquoten einrichten.

## P2.2 Backup und Recovery

- [ ] Automatische PostgreSQL-Backups einrichten.
- [ ] Backups außerhalb des Produktivservers speichern.
- [ ] Verschlüsselung und Zugriffsschutz für Backups konfigurieren.
- [ ] Aufbewahrungsfristen definieren.
- [ ] Regelmäßigen Restore-Test automatisieren oder dokumentiert durchführen.
- [ ] Wiederanlaufverfahren dokumentieren.

## P2.3 CI/CD erweitern

Der vorhandene Workflow führt Composer Audit, PHPStan und PHPUnit aus. Für einen Release-Prozess fehlen noch mehrere Stufen.

- [x] PostgreSQL-Service für Integrationstests ergänzen.
- [x] Doctrine-Migrationen und Schema-Validierung ergänzen.
- [ ] Frontend-/Tailwind-Build ergänzen.
- [ ] E2E-Tests ergänzen.
- [ ] Docker-Build in CI ausführen.
- [ ] Container-Image auf Schwachstellen prüfen.
- [ ] Image mit unveränderlichem Tag veröffentlichen.
- [ ] Deployment automatisieren.
- [ ] Migrationen kontrolliert ausführen.
- [ ] Smoke Tests nach Deployment ausführen.
- [ ] Rollback-/Recovery-Verfahren dokumentieren.
- [ ] Deployment nur aus freigegebenem Branch/Tag erlauben.

## P2.4 Dependency- und Release-Management

- [ ] `composer.lock` verbindlich versionieren.
- [ ] Composer Audit in CI beibehalten.
- [ ] Symfony-AI-Beta-Abhängigkeiten regelmäßig überprüfen.
- [ ] Abhängigkeiten nicht unkontrolliert mit `minimum-stability: beta` auflösen lassen.
- [ ] Update-Strategie und Sicherheitsupdates dokumentieren.
- [ ] PHP-, Symfony-, PostgreSQL- und Node-/Tailwind-Laufzeitversionen festlegen.
- [ ] Regelmäßige Updates in separaten Pull Requests testen.

## P2.5 SEO und öffentliche Seiten

- [ ] Aussagekräftige Title- und Meta-Description pro Destination.
- [ ] Canonical URLs.
- [ ] Open-Graph-Metadaten.
- [ ] `robots.txt` und XML-Sitemap.
- [ ] Saubere 404- und Fehlerseiten.
- [ ] Bildgrößen, Alt-Texte und Bildquellen dokumentieren.
- [ ] Strukturierte Daten nur für Inhalte einsetzen, die tatsächlich vorliegen und den Richtlinien entsprechen.
- [ ] Keine dünnen, automatisch generierten Destination-Seiten indexieren.

## P2.6 Barrierefreiheit und Responsive UI

- [ ] Semantische HTML-Struktur prüfen.
- [ ] Labels und Fehlermeldungen korrekt mit Formularfeldern verbinden.
- [ ] Tastaturbedienbarkeit sicherstellen.
- [ ] Sichtbare Fokuszustände ergänzen.
- [ ] Kontrastwerte prüfen.
- [ ] Bilder mit sinnvollen Alt-Texten versehen.
- [ ] Mobile Navigation umsetzen.
- [ ] Formulare und Timeline auf schmalen Displays testen.
- [ ] `prefers-reduced-motion` beachten, falls Animationen verwendet werden.

## P2.7 Produkt- und KI-Qualitätsmetriken

- [ ] Wizard-Abschlussrate messen.
- [ ] Erfolgreiche Reiseentwürfe messen.
- [ ] Speicherrate der Entwürfe messen.
- [ ] Fehlerquote je KI-Provider/Modell messen.
- [ ] Kosten pro erfolgreicher Reiseplanung berechnen.
- [ ] Affiliate-Klickrate messen.
- [ ] Messung datenschutzkonform gestalten.
- [ ] Keine Analytics-Events mit vollständigen Reise- oder Freitextinhalten senden.

---

# 5. P3 – Bewusst nach dem ersten Release möglich

Diese Funktionen sind im aktuellen Feature-Status noch offen, müssen aber nicht zwingend den ersten öffentlichen Release blockieren, sofern sie nicht als Kernversprechen beworben werden:

- Favoriten und persönliche Merkliste
- Vollständiger Admin-Bereich mit erweiterten Redaktionsworkflows
- PostGIS und fortgeschrittene geografische Suche
- Mehrsprachigkeit über Deutsch hinaus
- Mehrwährungsunterstützung
- Erweiterte Reisebearbeitung mit Drag-and-drop
- Offline-Modus beziehungsweise PWA
- Erweiterte Companion-Konversation mit Verlauf
- Weitere KI-Provider
- Erweiterte Affiliate-Conversion- und Umsatzreports
- B2B-Funktionen

**Wichtig:** Eine Funktion darf nur dann als „später“ eingestuft werden, wenn sie nicht im öffentlichen Marketing, in der Navigation oder im Release-Versprechen als bereits verfügbar dargestellt wird.

---

# 6. Konkrete Code-Stellen mit zusätzlichem Handlungsbedarf

Diese Punkte sind beim Lesen des Snapshots aufgefallen und sollten bei den oben genannten Arbeitspaketen ausdrücklich berücksichtigt werden.

| Datei/Bereich | Beobachtung | Erforderliche Anpassung |
|---|---|---|
| `config/packages/framework.yaml` | Default `APP_SECRET` ist `yourtrip` | Produktionsstart ohne sicheren externen Secret verhindern |
| `.env` | `APP_ENV=dev`, Platzhalter-Secrets | Keine produktive Verwendung; sichere Beispielkonfiguration |
| `.env.dev` | Fest eingecheckter Secret-Wert | Entfernen/rotieren und künftig nicht committen |
| `Dockerfile` | Kopiert gesamten Projektkontext; keine erkennbare Symfony-Fallback-Regel | `.dockerignore`, Apache-VHost/Fallback, Prod-Build |
| `templates/base.html.twig` | Referenziert `/css/app.css` | Asset-Pipeline korrekt anbinden |
| `composer.json` | `minimum-stability: beta`; Symfony-AI-Pakete im Lockfile Beta1 | Stabilität und Release-Risiko bewusst entscheiden |
| `migrations/` | Keine Migrationen vorhanden | Initialmigration und CI-Migrationsprüfung |
| `src/Controller/PlanController.php` | Status- und Ergebniszugriff über Bearer-Token | Ablauf, Cache-/Referrer-Policy, Token-Retention |
| `templates/plan/result.html.twig` | Anonymer Nutzer erhält Speichern-POST, obwohl Route Login erfordert | Registrierungs-/Login-Flow statt fehlerhaftem POST |
| `src/Controller/PlanController.php` | Speichern ist eine manuelle POST-Aktion | CSRF-Prüfung und Ownership-Tests |
| `templates/trips/itinerary.html.twig` | Manuelle POST-Formulare ohne sichtbaren CSRF-Token | Tokens für Hinzufügen und Löschen |
| `src/Controller/TripController.php` | Direkte Request-Parameter für Aktivitäten | Form/DTO, Constraints und fachliche Grenzen |
| `templates/trips/show.html.twig` | Companion-POST ohne sichtbaren CSRF-Token | CSRF und Eingabelimits |
| `src/Controller/CompanionController.php` | Frage ohne sichtbare Maximallänge/Rate Limit; `$user` wird nicht verwendet | Eingabevalidierung, Rate Limit, unnötigen Parameter entfernen |
| `src/Handler/GenerateTripHandler.php` | Fängt Fehler und setzt Status `failed`; Fehlerdetails werden geloggt | Sichere Fehlerklassifizierung, Retry/Monitoring, keine Tokenlogs |
| `src/Service/Planning/TripPlanningService.php` | Fallback wird genutzt, `usedAi` wird zurückgegeben | Ergebnisstatus und KI-/Fallback-Nutzung persistieren |
| `src/Service/Geo/DistanceCalculator.php` | Heuristische Distanz-/Zeitberechnung | Nicht als echte Route/Fahrzeit darstellen |
| `templates/legal/index.html.twig` | Rechtstext ist Platzhalter und enthält TMG-Referenz | Aktuelle, fachkundig geprüfte Rechtstexte |
| `feature-status.md` | Karte, Favoriten, Admin, Rate Limit und Migrationen sind offen | Nach Umsetzung konsequent aktualisieren |
| `README.md` | Empfiehlt `doctrine:schema:update --force` | Auf Migrationen umstellen |

---

# 7. Empfohlene Umsetzungsreihenfolge

Die Reihenfolge berücksichtigt technische Abhängigkeiten. Nicht mit visuellen Details beginnen, solange Produktions- und Datenbankgrundlagen fehlen.

## Sprint 1 – Produktionsfundament

- [x] P0.1 Produktionsumgebung und Secrets
- [x] P0.2 Docker-/Apache-Routing
- [x] P0.3 Asset-Pipeline, Tailwind und Stimulus
- [x] P0.4 Doctrine-Migrationen
- [ ] P1.2 PostgreSQL-Integrationstests

**Ergebnis:** Die Anwendung kann reproduzierbar und sicher in einer produktionsnahen Umgebung gestartet werden.

## Sprint 2 – Sicherheit und Datenintegrität

- [x] P0.5 CSRF für alle POST-Aktionen
- [x] P0.6 Eingabevalidierung
- [x] P0.7 Planungssitzungen und Speichern
- [x] P1.6 Rate Limiting
- [x] P1.8 Retention und Bereinigung
- [ ] Tests für Ownership und Manipulationsversuche

**Ergebnis:** Nutzeraktionen und personenbezogene Daten sind gegen die wichtigsten typischen Webrisiken abgesichert.

## Sprint 3 – Kernprodukt vollständig betreibbar machen

- [x] P1.1 Produktions-Messenger (Kern umgesetzt; Restpunkte: Retry-Strategie, Idempotenz-Test, Queue-Überwachung, Deployment-Automatisierung, siehe `docs/AI_AGENT_TASKPLAN.md`, AP-11)
- [x] P1.3 Initialdaten und Admin-/Redaktionsweg (AP-10 weitgehend umgesetzt; offen: produktiver Initialdatenbestand)
- [ ] P1.4 KI-Fehlerverhalten und Kostenkontrolle (AP-3)
- [ ] P1.5 Reiseplan-Validierung (AP-4)
- [x] P1.10 Affiliate-Angebote produktiv pflegen (Kern umgesetzt; Restpunkte siehe P1.10 und AP-8)

**Ergebnis:** Ein neuer Nutzer kann mit echten Inhalten eine Reise planen und ein verlässliches Ergebnis erhalten.

## Sprint 4 – Nutzerkonto und Produktumfang

- [ ] P1.7 Konto vervollständigen
- [ ] P1.9 Kartenansicht und Routing, falls Teil des Releaseversprechens
- [ ] Responsive und barrierearme UI
- [ ] Öffentliche Inhalte und Affiliate-Kennzeichnung prüfen

**Ergebnis:** Die zentralen Nutzerabläufe sind vollständig und verständlich.

## Sprint 5 – Release- und Betriebsfreigabe

- [ ] P0.8 Rechtstexte
- [ ] P1.11 Browser-/E2E-Tests
- [ ] P2.1 Monitoring
- [ ] P2.2 Backup/Restore
- [ ] P2.3 CI/CD und Smoke Tests
- [ ] P2.4 Dependency-Review
- [ ] P2.5 SEO-Grundlagen
- [ ] P2.6 Responsive-/Accessibility-Check
- [ ] Produktions-Staging und Release-Probe

**Ergebnis:** Release Candidate ist technisch und organisatorisch freigabefähig.

---

# 8. Verbindliche Release-Checkliste

Ein Release darf erst freigegeben werden, wenn alle Pflichtpunkte bestätigt sind.

## Infrastruktur und Deployment

- [ ] Produktionsumgebung läuft mit `APP_ENV=prod` und `APP_DEBUG=0`.
- [ ] Keine Secrets befinden sich im Repository oder Image.
- [ ] Apache/Webserver routet alle Symfony-Routen korrekt.
- [ ] Nur `public/` ist öffentlich erreichbar.
- [ ] Assets werden korrekt gebaut und ausgeliefert.
- [ ] Datenbankmigrationen laufen automatisiert.
- [ ] Messenger-Worker läuft stabil.
- [ ] Health Checks sind eingerichtet.

## Sicherheit und Datenschutz

- [ ] Alle POST-Aktionen sind CSRF-geschützt.
- [ ] Alle Eingaben werden serverseitig validiert.
- [ ] Rate Limits sind aktiv.
- [ ] Fremdzugriff auf Reisen ist getestet.
- [ ] Anonyme Tokens laufen ab.
- [ ] Datenexport und Kontolöschung funktionieren.
- [ ] Retention-Jobs laufen.
- [ ] Rechtstexte sind vollständig und geprüft.
- [ ] Affiliate-Kennzeichnung ist sichtbar.
- [ ] Logs enthalten keine Secrets oder unnötigen persönlichen Daten.

## Produkt

- [ ] Destinationen und Places sind produktiv befüllt.
- [ ] Reiseplanung funktioniert mit und ohne KI-Provider-Ausfall.
- [ ] KI-/Fallback-Ergebnisse sind unterscheidbar.
- [ ] Reiseentwürfe werden validiert.
- [ ] Nutzer können Reisen speichern und bearbeiten.
- [ ] Kartenfunktion ist umgesetzt oder aus dem Releaseversprechen entfernt.
- [ ] Affiliate-Angebote sind aktiv und geprüft.
- [ ] Mobile Nutzung ist getestet.

## Qualität und Betrieb

- [ ] `composer audit` ist ohne ungelöste kritische Findings.
- [ ] PHPStan läuft ohne unerklärte Fehler.
- [ ] PHPUnit läuft erfolgreich.
- [ ] PostgreSQL-Integrationstests laufen erfolgreich.
- [ ] Browser-/E2E-Kernworkflows laufen erfolgreich.
- [ ] Docker-Image wurde erfolgreich gebaut und gestartet.
- [ ] Smoke Tests nach Deployment sind erfolgreich.
- [ ] Backup und Restore wurden praktisch getestet.
- [ ] Monitoring und Fehlertracking sind aktiv.
- [ ] Rollback-/Recovery-Ablauf ist dokumentiert.

---

# 9. Release-Entscheidung

## Aktueller Status auf Basis des ZIP-Snapshots

**Noch nicht Ready to Release.**

Das ist keine Aussage, dass die vorhandene Implementierung schlecht ist. Das Fundament ist bereits vorhanden. Die Blocker liegen vor allem bei Produktionshärtung, reproduzierbarem Datenbankaufbau, CSRF und Eingabevalidierung, Asset-/Deployment-Konfiguration sowie den noch offenen Betriebs- und Datenschutzfunktionen.

**Update 2026-11-28 (Release-Prüfung):** Weiterhin NO-GO. Die aktuelle, gegen den Code verifizierte Punkteliste liegt im Abschnitt „Release-Prüfung“. Minimalkriterien für GO: AP-5 (Rate Limiting Login/Registrierung), AP-6 (Konto-Funktionen inkl. Datenexport/Kontolöschung), AP-1-Rest (Deployment-Check), AP-9 (E2E-Tests) sowie Backup-/Restore-Skripte; zusätzlich werden AP-3 und AP-4 für einen sauberen MVP empfohlen.

## Minimaler öffentlicher Releaseumfang

Wenn der erste Launch bewusst klein gehalten wird, sollte er mindestens Folgendes zuverlässig anbieten:

1. Öffentliche Landingpage und eine kuratierte Auswahl an Destinationen.
2. Funktionierender Reiseplanungs-Wizard.
3. Strukturierter Reiseentwurf mit nachvollziehbaren Warnungen.
4. Registrierung und sicheres Speichern einer Reise.
5. Reiseübersicht und grundlegende Bearbeitung.
6. Mindestens ein funktionsfähiger und rechtlich geprüfter Affiliate-Partner, sofern Affiliate-Monetarisierung zum Launch gehört.
7. Vollständige Rechts- und Datenschutzinformationen.
8. Sicherer und überwachter Produktionsbetrieb.

Karten, Favoriten, Mehrsprachigkeit und umfangreiche Komfortfunktionen können später kommen, sofern sie nicht als verfügbar beworben werden.

**Freigaberegel:** Kein öffentlicher Launch, solange ein P0-Punkt offen ist. P1-Punkte dürfen nur dann verschoben werden, wenn die betroffene Funktion ausdrücklich nicht Bestandteil des ersten Releases ist und weder Sicherheit noch Datenschutz, Datenintegrität oder Betriebssicherheit beeinträchtigt.

---

# 10. Arbeitsweise für EVIE/Cline/Coding-Agenten

Die Aufgaben sollten einzeln und in der angegebenen Reihenfolge umgesetzt werden. Nicht den gesamten Katalog in einem einzigen Auftrag bearbeiten lassen.

Für jedes Arbeitspaket gilt:

1. Relevante Dateien und Architekturunterlagen zuerst lesen.
2. Vorhandene Tests ausführen und Ausgangszustand dokumentieren.
3. Eine klar begrenzte Änderung implementieren.
4. Tests für Erfolg, Fehler und Missbrauch ergänzen.
5. PHPStan, PHPUnit und Formatierungsprüfung ausführen.
6. Bei Infrastrukturänderungen Docker-Build und Smoke Tests ergänzen.
7. `feature-status.md`, `SECURITY.md` und betroffene technische Dokumente aktualisieren.
8. Geänderte Dateien und verbleibende Risiken im Ergebnis nennen.
9. Keine Folgeaufgabe beginnen, wenn ein P0-Arbeitspaket nicht erfolgreich abgeschlossen ist.

**Empfohlener erster Coding-Agent-Auftrag:** Sprint 1 vollständig umsetzen, aber jede Teilaufgabe in einem eigenen Pull Request beziehungsweise klar abgegrenzten Commit halten. Anschließend Sprint 2 beginnen.

**Verbindliche Arbeitsliste für Coding-Agenten:** `docs/AI_AGENT_TASKPLAN.md` (Arbeitspakete AP-1 bis AP-12 mit Priorität, Aufgaben und Abnahmekriterien). Alle Aufgaben, die der Betreiber manuell erledigen muss, liegen in `docs/FINAL_TASKS_HUMAN.md` und dürfen niemals automatisiert oder simuliert werden (Implementierungsauftrag, Abschnitte 9 und 10).

