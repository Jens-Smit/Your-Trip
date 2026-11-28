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
| Rate Limiting | implemented | Cache-basiert; Plan-Wizard, Companion und Affiliate-Redirect (60/h); Login/Registrierung offen (Aufgabenplan AP-5) |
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
| Admin-Bereich (Destinationen/Places) | implemented | Destination-Manager `/admin/destinations`: Suche, Import-/Anreicherungslaeufe, Retry, Duplikate-Merge, CSV-Import/-Export (optional) |
| Automatischer geografischer Basisimport (Europa) | implemented | GeoNames-Adapter (CC BY 4.0), idempotente Upserts, Messenger-Batches je Land, `app:geo:import`; siehe `docs/DESTINATIONS.md` |
| Bedarfsgesteuerte Touristen-Anreicherung | implemented | OSM/Overpass-Adapter (ODbL), Frische-Fenster, `app:destination:enrich`; POIs/Unterkuenfte/Aktivitaeten on demand |
| Freitext-Destinationssuche im Wizard | implemented | `DestinationResolver` legt unbekannte Ziele on demand an; Planung ohne touristische Zusatzdaten moeglich |
| Affiliate-Zuordnung fuer Unterkuenfte | implemented | `AccommodationOfferMatcher`, nicht blockierend; Linkgenerierung nur mit aktiven, unterstuetzten Partnern |
| PostGIS | planned | aktuell Float-Koordinaten |
| Docker | implemented | Prod-Image mit Apache-VHost, Healthcheck, keine Env-Dateien im Image |
| Rechtstexte | implemented | Datenflüsse der tatsächlichen Implementierung; Betreiberangaben + fachkundige Prüfung vor Livegang erforderlich (Betreiber-Aufgabenplan H-3) |
| Release-Planung: Implementierungsauftrag und Aufgabenpläne | implemented | `docs/IMPLEMENTIERUNGSAUFTRAG.md` (verbindliche Vorgabe), `docs/AI_AGENT_TASKPLAN.md` (Coding-Agent), `docs/FINAL_TASKS_HUMAN.md` (Betreiber) |
| KI-Nutzungs-/Kostenerfassung (Modell, token_usage, Laufzeit, Fallback) | planned | Aufgabenplan AP-3 |
| Konto-Funktionen (E-Mail-Verifikation, Passwort-Reset, Datenexport, Kontolöschung) | planned | Aufgabenplan AP-6; erfordert Mailer-Entscheidung des Betreibers (H-4) |
| E2E-Tests (Playwright) | planned | Aufgabenplan AP-9 |
| Affiliate-Ausbau (Dublettenprüfung, Reisezeitraum/Saison, Link-Health-Check, Feed-Import, Conversion-Import, weitere Adapter) | planned | Aufgabenplan AP-8; Feed-/Conversion-Import erst nach Klärung durch den Betreiber (H-2/H-7) |
