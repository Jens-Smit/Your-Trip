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
| Tagesplanung bearbeiten | tested | Aktivitäten hinzufügen/entfernen |
| Travel Companion | implemented | F&A zum Plan; keine Plan-Änderungen ohne Bestätigung (nur Antworttext) |
| Affiliate-Redirect (kein Open Redirect) | tested | HTTPS + Host-Allowlist, 404 bei Verstoß |
| Affiliate-Klick-Tracking | tested | datensparsam, ohne IP/Referrer |
| Kartenansicht (MapLibre) | planned | Provider-Auswahl offen (Plan 11.2) |
| Favoriten | planned | |
| Admin-Bereich | planned | |
| Rate Limiting | planned | |
| Doctrine-Migrationen | planned | Tests nutzen SchemaTool |
| PostGIS | planned | aktuell Float-Koordinaten |
| Docker | implemented | Dockerfile vorhanden, Compose/Prod-Deployment folgt |
| Rechtstexte | planned | vor Livegang fachkundig prüfen |
