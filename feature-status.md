# Feature-Status

| Feature | Status | Anmerkung |
|---|---|---|
| Symfony-Gerüst (7.4, PHP 8.4, Twig, Messenger, Doctrine) | tested | CI grün erforderlich |
| CI-Pipeline (Composer-Audit, PHPStan 9, PHPUnit) | implemented | GitHub Actions, PHP 8.4 |
| Landingpage | tested | Responsives HTML-Mockup-Design auf Tailwind-CSS-v4-Basis: vollbreite Hero-Sektion mit Schnellerfassung, Trust-Leiste, Destination-Karten und dreistufiger Erklärung (Standalone-CLI-Build, `scripts/build-css.sh`) |
| Destination-Übersicht/-Detail | tested | KI-freie Volltextsuche + Land-Filter (`/destinations?q=&country=`) mit Live-Suche beim Tippen (debounced Auto-Submit, `public/js/live-search.js`), On-Demand-Anlage unbekannter Ziele über GeoNames mit Photon-Fallback bei API-Fehlern (Rate-Limit 20/h je IP), lizenzfreie Bilder (Wikimedia Commons) inkl. Attribution/Lizenz, Aktivitäten auf der Detailseite |
| Place-Detail | tested | Unsichere Angaben als Schätzung gekennzeichnet |
| Reiseplanungs-Wizard (3 Formulargruppen, Validierung) | tested | Alle bisherigen Felder serverseitig validiert; optisch gruppiert in Ziel/Zeitraum, Reisende/Budget und Interessen; Schnellerfassung auf der Startseite füllt Ziel, Startdatum und Erwachsene per GET vor, ohne eine Session zu erzeugen; Datums-Synchronisation via JS |
| Anonyme Planungssession + Status-Endpunkt | tested | sync-Messenger im Dev/Test; Prod: Doctrine-Transport |
| KI-Generierung (symfony/ai-bundle, OpenAI) | implemented | Agent `trip_planner`; ohne Key deterministischer Fallback |
| Strukturelle Validierung der KI-Ausgabe | tested | `AiTripDraftGenerator` + Unit-Tests |
| Plausibilitätsprüfung (Zeiten, Distanzen, Budget) | tested | `TripDraftValidator`, Haversine |
| Registrierung/Login | tested | Passwort-Mindestlänge 12, CSRF |
| Navigation mit User-Dropdown | tested | Responsive Desktop-/Mobile-Navigation mit aktiver Route; nicht angemeldet: Startseite/Reiseziele/Aktivitäten/Premium plus User-Icon-Dropdown (Anmelden/Registrieren, `<details>` ohne JS); angemeldet: zusätzlich Reise planen/Meine Reisen, Dropdown mit Premium-Status/Konto/Admin/Abmelden; Planen-Buttons verweisen bei anonymen Nutzern auf den Login |
| Reise speichern nach Registrierung | tested | Erst nach Bestätigung (`/plan/{token}/save`) |
| Trip-Zugriffsschutz | tested | `TripVoter`, 403 für fremde Reisen |
| Tagesplanung bearbeiten | tested | Aktivitäten hinzufügen/entfernen, CSRF + serverseitige Validierung (DTO) |
| Travel Companion | implemented | F&A zum Plan; CSRF, Eingabelimits (4–500 Zeichen) und Rate Limit |
| Affiliate-Redirect (kein Open Redirect) | tested | HTTPS + Host-Allowlist, 404 bei Verstoß; nur GET |
| Affiliate-Klick-Tracking | tested | datensparsam, ohne IP/Referrer |
| CSRF-Schutz aller POST-Aktionen | tested | inkl. Logout; 403 bei ungültigem Token |
| Rate Limiting | tested | Cache-basiert; Plan-Wizard, Companion und Affiliate-Redirect (60/h); Login 5/15 Min (`login_throttling`, `LoginRateLimiter`), Registrierung 5/Stunde; anonyme Planungssitzungen 10/Stunde je IP (AP-5); `TRUSTED_PROXIES` fuer `X-Forwarded-For` |
| Planungssitzungen (Login-Pflicht) | tested | Reiseplanung nur mit Konto (`/plan` hinter `ROLE_USER`); Sitzungen sind dem Nutzer zugeordnet (Migration `Version20260801120000`), Fremdzugriff auf fremde Tokens liefert 404; 48 h Ablauf, no-store, automatische Bereinigung (`app:planning-sessions:purge`); Rate-Limits je Konto statt je IP |
| Health/Readiness-Endpunkte | tested | `/health`, `/health/ready` (DB-Check), Docker-Healthcheck |
| Frontend-Assets | implemented | CSS aus `public/css` (Tailwind v4, Build via `scripts/build-css.sh` aus `assets/tailwind/source.css`), nginx-Cache-Header; Inter und Manrope als variable Fonts selbst gehostet unter `public/assets/fonts` inklusive OFL-Lizenzen, keine Google-Fonts-Anfrage; Stimulus bleibt zurückgestellt |
| Doctrine-Migrationen | tested | CI migriert leere PostgreSQL-DB; Bestandsmigration-Test (vorheriges Release-Schema, Daten bleiben erhalten) laeuft im CI-Job `postgres-integration`; Rollback-/Forward-Fix-Strategie in DATABASE.md (AP-2) |
| nginx-Fallback-Routing im Docker-Image | implemented | `try_files ... /index.php`, nur `public/` erreichbar, `.dockerignore` |
| Premium-Abrechnung (Mollie, PB-1 bis PB-9) | tested | Tarif-/Checkout-Seiten (`/pricing`), Webhook `/billing/webhook` mit API-Verifizierung und Idempotenz, Kündigung mit Restlaufzeit, fortlaufende Belege als PDF (Paragraph 14 UStG), `app:billing:sync`; SDK `mollie/mollie-api-php` ^3.9, Mock-Bindung im Test-Env; Details `docs/UMSETZUNGSPLAN_PREMIUM_BILLING.md` |
| Premium-Feature-Gates | tested | Free-Tier: max. 3 gespeicherte Reisen (`PREMIUM_FREE_MAX_TRIPS`), Companion 20/Tag; Premium: 100 KI-Entwürfe/Tag je Konto, unbegrenzte Reisen/Companion, PDF-Export, Budget-Tagessummen |
| Kartenansicht (OpenStreetMap/Leaflet) | implemented | Interaktive OSM-Karte (Leaflet 1.9.4 lokal vendiert, BSD-2) je Reise/Entwurf; immer sichtbar (ohne Marker auf das Reiseziel zentriert); Marker fuer Aktivitaeten, Unterkuenfte, Gastronomie; Verbindungen je Tag als gekennzeichnete Luftlinien inkl. Mobilitaets-Hinweis; OSM-Tile-Nutzungsrichtlinie mit Attribution eingehalten |
| KI-Pflicht (Fallback entfernt) | implemented | Anforderung: Reiseplanung nur mit KI. `DeterministicTripDraftGenerator` entfernt (dokumentierte Migration); ohne KI schlaegt die Session fehl (Status `failed`, transparente Meldung); Test-Env nutzt `CannedTripPlannerAgent` |
| Gastronomie-Anreicherung (OSM) | implemented | Overpass `amenity`-Import (restaurant/cafe/bar/...), Empfehlungen auf der Ergebnis-Seite |
| Lizenzfreie Startseiten-Bilder | implemented | Wikimedia-Commons-Adapter (Lizenz + Attribution werden gemeinsam gespeichert, 30-Tage-Fenster); Lookup laeuft asynchron ueber Messenger (`FetchDestinationImagesMessage`) ausserhalb des Render-Pfads mit hartem 5-s-Timeout; Fehlversuche werden einen Tag negativ gecacht (keine Request-Sturms); Endpoint-Env optional mit Default; Netzwerk-, Konfigurations- und DB-Fehler fuehren nie zum Abbruch der Startseite; Migration `Version20260701120000` |
| Wizard-UX (Textfeld, Datum, Budget) | implemented | Reiseziel als Freitext (Dropdown entfernt), Enddatum wird automatisch auf Startdatum gesetzt und ist nicht frueher waehlbar, Budget-Eingabe in Euro statt Cent (DTO bleibt Minor Units) |
| Aktivitäten-Suche (ohne KI) | tested | `/activities?q=&destination=&category=` durchsucht alle über OSM/Overpass oder den Photon-Fallback angereicherten Aktivitäten; Kategorie-Filter (Tour, Freizeitpark, Wassersport, Wandern, Sport, Sonstiges) mit Dropdown nur verwendeter Kategorien; exakte vorhandene Zielnamen stoßen die Anreicherung auch ohne `destination` an; Repository-Suche ohne KI-Beteiligung; Live-Suche beim Tippen (debounced Auto-Submit, `public/js/live-search.js`) |
| Aktivitäts-Katalog (OSM) | tested | `OsmCategoryCatalog::ACTIVITY_TAGS` (leisure=*, ~29 Werte) plus `ACTIVITY_EXTRA_TAGS` (sport=*, ~37 Werte) werden auf die sechs internen Kategorien gemappt; beide Gateways (Overpass + Photon) fragen beide Tag-Dimensionen ab; Labels zentral in `ActivityCategories` statt Twig-Mapping; Anreicherungs-TTL 1 Tag |
| Aktivitäten in der KI-Planung (M2) | tested | Angereicherte Aktivitäten (mit externalId) bilden neben den Orten den zweiten Datenpool des Planungs-Prompts (`Available activities`); der KI-Entwurf referenziert sie per `activityId`, Persistierung verlinkt `TripActivity.activity` (Migration `Version20260901120000`); Validierung prueft unbekannte Referenzen und Reisezeiten auch zwischen Aktivitaeten |
| Planung wartet auf Anreicherung (M1) | tested | `GenerateTripHandler` verschiebt die Generierung, solange ein Ziel weder Ort noch Aktivitaet hat (3 Wiederholungen, Delay 60/120/240 s via `DelayStamp`, Anreicherungs-Dispatch je Versuch); danach scheitert die Session transparent mit Meldung (`trip_planning_session.message`), die der Status-Endpunkt und die Ergebnis-Seite anzeigen |
| Frische-Logik + Leerlauf-Backfill (M3) | tested | Anreicherungslaefe ohne Ort/Aktivitaet setzen `lastEnrichedAt` nicht mehr (Ziel bleibt stale und wird erneut versucht); `app:destinations:enrich-empty` (taeglich im Scheduler) reichert publizierte Ziele ohne touristische Daten nach |
| KI-Aktivitaets-Seeding (M4) | tested | Agent `activity_seeder` (`AI_SEEDER_MODEL`, Default `mistral-small-latest`) ergaenzt duenne Ziele unter `app.enrich.min_activities` (Default 3) um echte, namensdeduplizierte Vorschlaege; Speicherung unter DataSource `ai_seeded` mit sichtbarem „KI-Vorschlag“-Badge und Fussnote (Mistral AI); Seeding ist Best-Effort und bricht nie die Anreicherung; Nutzung wird ueber `AiGenerationUsage` (Purpose `activity_seeder`) abgerechnet; Katalog um escape_game, trampoline_park, dance, squash, curling, netball erweitert |
| Favoriten | planned | |
| Admin-Bereich (Affiliate) | implemented | Partner-Onboarding, Credentials (verschlüsselt), Testlink, Angebotsverwaltung, Audit-Log; nur `ROLE_ADMIN` |
| Affiliate-Partnerkatalog + Status-Lifecycle | tested | `docs/AFFILIATE_PARTNERS.md`; Aktivierung nur nach bestätigtem Testlink |
| Affiliate-Adapter (Travelpayouts) | implemented | offizielle Links-API (verifiziert), HTTP-Mock-Tests; nicht als live bestätigt |
| Automatische Affiliate-Linkgenerierung | tested | deterministisch/idempotent, Host-Allowlist, getrennte Speicherung |
| Affiliate-Angebote auf Destinationseiten | implemented | Kennzeichnung als Werbung/Partnerangebot, `rel="nofollow sponsored"` |
| Messenger-Worker (Compose) | implemented | `messenger:consume async` + `failed`-Transport, `messenger_messages` via Migration |
| Zeitgesteuerte Aufgaben (Scheduler-Container) | implemented | compose-Service `scheduler` (`docker/scheduler/scheduler.sh`): stündlich `app:planning-sessions:purge`, täglich `app:ai-usage:purge`, `app:affiliate:link-check --limit=50` und `app:billing:sync` (PB-H-5) |
| Admin-Bereich (Destinationen/Places) | implemented | Destination-Manager `/admin/destinations`: Suche, Import-/Anreicherungslaeufe, Retry, Duplikate-Merge, CSV-Import/-Export (optional) |
| Admin-Logbereich und Admin-Freigabe | tested | `/admin/logs` nur mit `ROLE_ADMIN`, max. 200 Zeilen/1 MB, Secret-Maskierung, HTML-Escaping und `no-store`; `app:user:promote <email>` für manuelle Freigabe bestehender Konten; Unit-/Functional-Tests sowie PHPStan und PHPUnit mit SQLite/PostgreSQL in CI grün |
| Automatischer geografischer Basisimport (Europa) | implemented | GeoNames-Adapter (CC BY 4.0), idempotente Upserts, Messenger-Batches je Land, `app:geo:import`; siehe `docs/DESTINATIONS.md` |
| Bedarfsgesteuerte Touristen-Anreicherung | implemented | OSM/Overpass-Adapter (ODbL) mit Photon-Fallback bei API-Fehlern, normalisierte OSM-IDs und kurzzeitiger Primärquellen-Sperre; Frische-Fenster, `app:destination:enrich`; POIs/Unterkuenfte/Aktivitaeten on demand |
| Freitext-Destinationssuche im Wizard | implemented | `DestinationResolver` legt unbekannte Ziele on demand über GeoNames oder bei API-Fehlern über Photon an; OSM-Ziele erhalten keine falsche GeoNames-ID; Planung ohne touristische Zusatzdaten moeglich |
| Affiliate-Zuordnung fuer Unterkuenfte | implemented | `AccommodationOfferMatcher`, nicht blockierend; Linkgenerierung nur mit aktiven, unterstuetzten Partnern |
| PostGIS | planned | aktuell Float-Koordinaten |
| Docker | implemented | Prod-Image mit nginx-Serverblock + PHP-FPM, Healthcheck, keine Env-Dateien im Image |
| Rechtstexte | implemented | Datenflüsse der tatsächlichen Implementierung; Impressum mit Betreiberangaben ergänzt (Jens Smit, Einzelunternehmen, info@yourtrip.eu), DSE um Empfänger (IONOS SE, Mistral AI, Mollie), Speicherfristen und Drittlandtransfers konkretisiert; fachkundige Prüfung vor Livegang erforderlich (PB-H-3) |
| Release-Planung: Implementierungsauftrag und Aufgabenpläne | implemented | `docs/IMPLEMENTIERUNGSAUFTRAG.md` (verbindliche Vorgabe), `docs/AI_AGENT_TASKPLAN.md` (Coding-Agent), `docs/FINAL_TASKS_HUMAN.md` (Betreiber) |
| KI-Nutzungs-/Kostenerfassung (Modell, token_usage, Laufzeit, Fallback) | tested | `AiGenerationUsage` je Generierung; Nutzungslimits (10/Tag je IP, Tages-Tokenbudget `AI_DAILY_TOKEN_BUDGET`), Fallback transparent in der UI gekennzeichnet (`used_ai`, Migration `Version20260501120000`); Log-Redaktionstests (AP-3) |
| Konto-Funktionen (E-Mail-Verifikation, Passwort-Reset, Datenexport, Kontolöschung) | tested | `symfony/mailer` (MAILER_DSN/MAILER_FROM, Versanddienst bleibt Betreiber-Entscheidung H-4); Einmal-Tokens (SHA-256-Hash, 24 h/60 min TTL), Export als JSON, Löschung mit Passwort-Wiederholung (AP-6) |
| E2E-Tests (Playwright) | implemented | `tests/e2e` (Registrierung/Login, Reise planen/speichern, Affiliate-Redirect), CI-Job `e2e`; JS-/Konsolen-Fehler und fehlende Assets sind Testfehler (Auto-Fixture), Mobile-Viewport-Projekt (Pixel 7) (AP-9) |
| Affiliate-Ausbau (Dublettenprüfung, Reisezeitraum/Saison, Link-Health-Check, Feed-Import, Conversion-Import, weitere Adapter) | implemented | Dublettenpruefung (Partner + Ziel-URL), Saison-Feld, Link-Health-Check `app:affiliate:link-check` (Limit, 1 s Pause, kein Auto-Deaktivieren); Feed-/Conversion-Import bleibt offen bis Betreiberklaerung (H-2/H-7) (AP-8) |
| Deployment-Check (`app:deployment:check`) | tested | Prueft APP_ENV/APP_DEBUG und alle Pflicht-Secrets (APP_SECRET, DATABASE_URL, MESSENGER_TRANSPORT_DSN, AFFILIATE_ENCRYPTION_KEY), kontrollierter Abbruch; CI-Job mit Beispiel-Umgebung (AP-1) |
| Startverhalten bei DB-Ausfall | tested | `/health` ohne DB (kein Crash-Loop), `/health/ready` 503, Worker warten mit `--sleep=1` + `restart: unless-stopped` (AP-1) |
| Backup-/Restore-Skripte (pg_dump) | implemented | `scripts/db/backup.sh` / `restore.sh`; Echtausfuehrung obliegt dem Betreiber (H-5) (AP-2) |
| PHPUnit gegen PostgreSQL | implemented | CI-Job `postgres-integration`; Schema-Reset je Test (AP-2) |
| Monitoring (GlitchTip) | implemented | `sentry/sentry-symfony`, `SENTRY_DSN` (GlitchTip, Sentry-API-kompatibel), PII-Off; Deployment-Check verlangt DSN; Alarmierung eingerichtet werden in GlitchTip (AP-11, siehe `docs/MONITORING.md`) |
| KI-Plattform Mistral | implemented | `symfony/ai-mistral-platform`, `trip_planner`=`mistral-medium-latest`, `companion`=`mistral-small-latest`, `MISTRAL_API_KEY`; Fallback unveraendert (Abschnitt 10.7) |
| Deployment-Workflow (GitHub Secrets) | implemented | `.github/workflows/deploy.yml`: SSH-Deploy, einzelne Secrets (Mail/DB/KI), URL-encoded DSN-Zusammensetzung, Backup vor Migration, Deployment-Check + Smoke-Test |
| Messenger-Restpunkte | tested | Retry-Strategie bewusst konfiguriert (3 Versuche, exponentieller Backoff), Doppelzustellungs-/Idempotenztest, Queue-Ueberwachung `app:messenger:stats` (AP-11) |
| Retention/Datenminimierung | tested | Rotierende Logs (14 Tage, `MONOLOG_MAX_FILES`), `app:ai-usage:purge` (365 Tage), Sitzungen 48 h; Prompt-Datenminimierung dokumentiert (AP-7) |
| Fixtures + redaktioneller Admin-Bereich | tested | `app:fixtures:load` (idempotent, Luebeck-Fixture), Admin-CRUD fuer Destinationen/Places (anlegen, bearbeiten, veröffentlichen/deaktivieren, CSRF) (AP-10) |
| SEO-Grundlagen | tested | Meta-Description, Canonical, Open Graph, robots.txt, Sitemap, saubere 404-Seite (AP-11) |
| Accessibility-Basics | implemented | Skip-Link, ARIA-Label/Alert, `lang`; vollständiges Audit bleibt Betreiber (AP-11) |
| Produkt-/KI-Metriken | tested | `app:metrics:report`, nur aggregierte Zähler ohne personenbezogene Daten (AP-11) |
| Dependency-Management | implemented | Update-/Security-Strategie dokumentiert (`docs/DEPENDENCY_MANAGEMENT.md`); `composer audit` in CI (AP-11) |

