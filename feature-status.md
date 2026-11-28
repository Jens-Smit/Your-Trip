# Feature-Status

| Feature | Status | Anmerkung |
|---|---|---|
| Symfony-Gerüst (7.4, PHP 8.4, Twig, Messenger, Doctrine) | tested | CI grün erforderlich |
| CI-Pipeline (Composer-Audit, PHPStan 9, PHPUnit) | implemented | GitHub Actions, PHP 8.4 |
| Landingpage | tested | Farbpalette/Typografie des Plans als CSS-Umsetzung; Tailwind-Build folgt |
| Destination-Übersicht/-Detail | tested | |
| Place-Detail | tested | Unsichere Angaben als Schätzung gekennzeichnet |
| Reiseplanungs-Wizard (5 Schritte, Validierung) | tested | Serverseitig validiert; Schritt-Navigation via JS folgt (Stimulus) |
| Anonyme Planungssession + Status-Endpunkt | tested | sync-Messenger im Dev/Test; Prod: Doctrine-Transport |
| KI-Generierung (symfony/ai-bundle, OpenAI) | implemented | Agent `trip_planner`; ohne Key deterministischer Fallback |
| Strukturelle Validierung der KI-Ausgabe | tested | `AiTripDraftGenerator` + Unit-Tests |
| Plausibilitätsprüfung (Zeiten, Distanzen, Budget) | tested | `TripDraftValidator`, Haversine |
| Registrierung/Login | tested | Passwort-Mindestlänge 12, CSRF |
| Reise speichern nach Registrierung | tested | Erst nach Bestätigung (`/plan/{token}/save`) |
| Trip-Zugriffsschutz | tested | `TripVoter`, 403 für fremde Reisen |
| Tagesplanung bearbeiten | tested | Aktivitäten hinzufügen/entfernen, CSRF + serverseitige Validierung (DTO) |
| Travel Companion | implemented | F&A zum Plan; CSRF, Eingabelimits (4–500 Zeichen) und Rate Limit |
| Affiliate-Redirect (kein Open Redirect) | tested | HTTPS + Host-Allowlist, 404 bei Verstoß; nur GET |
| Affiliate-Klick-Tracking | tested | datensparsam, ohne IP/Referrer |
| CSRF-Schutz aller POST-Aktionen | tested | inkl. Logout; 403 bei ungültigem Token |
| Rate Limiting | implemented | Cache-basiert, Plan-Wizard + Companion |
| Anonyme Planungssitzungen | tested | 48 h Ablauf, no-store, automatische Bereinigung (`app:planning-sessions:purge`) |
| Health/Readiness-Endpunkte | tested | `/health`, `/health/ready` (DB-Check), Docker-Healthcheck |
| Frontend-Assets | implemented | CSS aus `public/css`, Apache-Cache-Header; Tailwind/Stimulus bewusst zurückgestellt |
| Doctrine-Migrationen | implemented | Initiale Migration; CI migriert leere PostgreSQL-DB |
| Apache-Fallback-Routing im Docker-Image | implemented | `FallbackResource`, nur `public/` erreichbar, `.dockerignore` |
| Kartenansicht (MapLibre) | planned | Nicht Teil des ersten Releaseversprechens |
| Favoriten | planned | |
| Admin-Bereich (Affiliate) | implemented | Partner-Onboarding, Credentials (verschlüsselt), Testlink, Angebotsverwaltung, Audit-Log; nur `ROLE_ADMIN` |
| Affiliate-Partnerkatalog + Status-Lifecycle | tested | `docs/AFFILIATE_PARTNERS.md`; Aktivierung nur nach bestätigtem Testlink |
| Affiliate-Adapter (Travelpayouts) | implemented | offizielle Links-API (verifiziert), HTTP-Mock-Tests; nicht als live bestätigt |
| Automatische Affiliate-Linkgenerierung | tested | deterministisch/idempotent, Host-Allowlist, getrennte Speicherung |
| Affiliate-Angebote auf Destinationseiten | implemented | Kennzeichnung als Werbung/Partnerangebot, `rel="nofollow sponsored"` |
| Messenger-Worker (Compose) | implemented | `messenger:consume async` + `failed`-Transport, `messenger_messages` via Migration |
| Admin-Bereich (Destinationen/Places) | implemented | `/admin/content`, Provenance-Felder, Import `app:content:import` (Standard unveroeffentlicht) |
| E-Mail-Verifikation & Passwort-Reset | tested | einmalige, gehashte Tokens (60 Min.), symfony/mailer (`MAILER_DSN`), generische Rueckmeldungen |
| Kontoloeschung & Datenexport | tested | Loeschung mit Passwort-Bestaetigung + CSRF inkl. Abhaengigkeiten; JSON-Export |
| Rate Limiting Login/Registrierung/Reset | implemented | `login_throttling` + Cache-basierte Limiter je IP |
| KI-Nutzungsprotokollierung | implemented | `used_ai/ai_model/ai_duration_ms/ai_status/ai_error` auf Planungssession |
| Deployment-Check | implemented | `bin/console app:deployment:check` blockiert unsichere Produktivkonfiguration |
| Backup/Restore | implemented | `docker/db/backup.sh`/`restore.sh`, Retention, Compose-Volume; Restore-Test Betreiber-Aufgabe |
| E2E-Tests (Playwright) | implemented | `e2e/`, `scripts/e2e.sh`, Workflow `e2e.yml` (Browserlauf noch zu validieren) |
| PostGIS | planned | aktuell Float-Koordinaten |
| Docker | implemented | Prod-Image mit Apache-VHost, Healthcheck, keine Env-Dateien im Image |
| Rechtstexte | implemented | Datenflüsse der tatsächlichen Implementierung; Betreiberangaben + fachkundige Prüfung vor Livegang erforderlich |
