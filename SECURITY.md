# Sicherheit

Umgesetzte Anforderungen (Entwicklungsplan, Abschnitt 13):

- Passwörter: Symfony Password-Hasher (argon2id/bcrypt auto), Mindestlänge 12.
- CSRF: aktiviert; alle zustandsändernden POST-Aktionen (Speichern, Aktivität
  hinzufügen/entfernen, Companion, Logout) tragen und prüfen einen eigenen
  CSRF-Token; ungültige Tokens führen zu HTTP 403.
- Zugriffskontrolle: `/trips*` nur für `ROLE_USER` (Firewall), Trip-Zugriff
  zusätzlich über `TripVoter` (Besitzprüfung) – auch für Einzelzugriffe.
- Offene Redirects: Affiliate-Redirects nur über gespeicherte Ziel-URL bzw.
  verifizierten Affiliate-Link, HTTPS-Pflicht, CRLF-Schutz und Host-Allowlist
  des Partners inkl. verifizierter Netzwerk-Redirect-Hosts (`AffiliateRedirectResolver`, `AffiliateUrlGuard`);
- Affiliate-Credentials werden AES-256-GCM-verschlüsselt gespeichert
  (`SecretCipher`, Schlüssel `AFFILIATE_ENCRYPTION_KEY` außerhalb der Datenbank,
  Fail-closed bei fehlendem Schlüssel; Rotation erfordert erneutes Speichern der
  Partner-Secrets). Secrets werden nie im Klartext zurückgegeben, geloggt oder
  an Templates/JSON-Responses übergeben (`CredentialVault`);
- Admin-Bereich `/admin/affiliate` nur für `ROLE_ADMIN`, alle Aktionen mit CSRF;
  Statuswechsel und Konfigurationsänderungen werden im Audit-Log
  (`AffiliateAuditLog`) ohne Secrets protokolliert.
  Route nur per GET erreichbar.
- Admin-Logbereich `/admin/logs` nur für `ROLE_ADMIN` (Firewall und
  `IsGranted`), ausschließlich GET, mit `no-store`, `Referrer-Policy:
  no-referrer` und `X-Robots-Tag: noindex`. Er liest höchstens 1 MB und zeigt
  maximal 200 Zeilen der aktuellen Umgebung. Übliche Secret-Schlüssel,
  URL-Zugangsdaten und Bearer-Tokens werden maskiert; Twig escaped alle
  Logzeilen. Die Maskierung ersetzt nicht die Vorgabe, keine Secrets oder
  unnötigen personenbezogenen Daten zu protokollieren.
- KI-Ausgaben werden strukturell validiert, bevor Daten persistiert werden.
- Externe API-Schlüssel (GeoNames, Overpass, OpenRouteService `ORS_API_KEY`,
  MISTRAL_API_KEY) werden ausschließlich über Umgebungsvariablen injiziert und
  nie geloggt oder an Templates/Responses übergeben. Der OpenRouteService-
  Adapter (RI-5) überträgt nur Koordinatenpaare, ohne Key bleibt der
  Luftlinien-Fallback aktiv (kein toter Pfad, kein Attrappen-Routing).
- Validierung aller Nutzereingaben (Validator-Constraints + Form-Types);
  manuelle POST-Parameter laufen über validierte DTOs (`TripActivityInput`).
- Planungssitzungen nur für angemeldete Nutzer (`/plan` hinter `ROLE_USER`)
  über 64-Zeichen-Zufallstoken, keine Sequential-IDs; Sitzungen sind dem
  erstellenden Konto zugeordnet, fremde Tokens liefern HTTP 404 (keine
  Existenz-Preisgabe). Tokens laufen nach 48 Stunden ab (HTTP 404 danach),
  Antworten mit `Cache-Control: no-store` und `Referrer-Policy: no-referrer`.
- Rate Limiting: cache-basiert für den Plan-Wizard (20/Fenster), den
  Companion und den Affiliate-Redirect (`/out/affiliate/{id}`,
  60 Anfragen/Stunde). Login: `login_throttling` mit 5 Versuchen pro 15
  Minuten je Benutzername und IP (`src/Security/LoginRateLimiter.php`);
  Registrierung: 5 Registrierungen pro Stunde und IP. Überschreitung wird
  mit HTTP 429 bzw. einer allgemeinen Fehlermeldung beantwortet (AP-5).
- AP-5: Planungssitzungen sind auf 10 Sitzungen pro Stunde und Konto
  begrenzt (cache-basiert, Hash des Bucket-Namens). Das 11. Erstellen wird
  mit einer allgemeinen Fehlermeldung abgelehnt.
- AP-3: KI-Kostendeckelung: höchstens 10 KI-Generierungen pro Konto und Tag
  (`ai_generation.user.<id>`); bei Erreichung schlägt die Sitzung
  transparent fehl (KI-Pflicht, kein deterministischer Fallback).
  Zusätzlich begrenzt ein globales Tagesbudget (`AI_DAILY_TOKEN_BUDGET`,
  Standard 500000 Token) die Anbieterkosten (`AiUsageGuard`).
- Secrets: keine produktiven Secrets im Repository oder Docker-Image;
  `APP_SECRET`, `DATABASE_URL`, `MISTRAL_API_KEY`, `SENTRY_DSN` etc. werden
  ausschließlich zur Laufzeit injiziert. Das Deployment
  (`.github/workflows/deploy.yml`) liest Mail-Server/Benutzer/Passwort und
  DB-Zugriff aus einzelnen GitHub Secrets und setzt `DATABASE_URL`/
  `MAILER_DSN` erst im Workflow URL-encoded zusammen (keine Probleme mit
  Sonderzeichen in Passwörtern).
- Fehlertracking: GlitchTip (Sentry-API-kompatibel) über `SENTRY_DSN`
  (`sentry/sentry-symfony`, `send_default_pii: false`); der Deployment-Check
  verlangt den DSN in Produktion.
- Bereinigung und Aufbewahrungsfristen (AP-7):
  - Planungssitzungen: 48 Stunden, danach Löschung inklusive nicht
    gespeicherter Entwürfe (`app:planning-sessions:purge`, täglich per Cron).
  - Anwendungslogs: rotierende Dateien, Standard 14 Tage
    (`MONOLOG_MAX_FILES`, Monolog-Handler `rotating_file`). In Logs werden
    keine API-Schlüssel und keine unnötigen personenbezogenen Inhalte
    geschrieben (getestet: `TripPlanningServiceTest`).
  - KI-Nutzungserfassung: Löschung nach 365 Tagen
    (`app:ai-usage:purge --days=365`, täglich per Cron; nur Zähler ohne
    personenbezogene Inhalte).
  - Affiliate-Klicks: datensparsam ohne IP/Referrer; Löschfrist nach
    betrieblicher Entscheidung (Betreiber, H-3-Doku).
- Health/Readiness: `/health` und `/health/ready` (Datenbank-Check).
- Affiliate-Klicks werden datensparsam (ohne IP, ohne Referrer) protokolliert.

Konto (AP-6): E-Mail-Verifikation und Passwort-Reset verwenden
Einmal-Tokens (32 Byte Zufall, nur SHA-256-Hashes gespeichert, TTL 24 h bzw.
60 min). Passwort-Reset-Antworten sind für bekannte und unbekannte Adressen
identisch (kein Account-Enumeration). Datenexport als JSON-Download,
Kontolöschung nur nach Passwort-Wiederholung und mit CSRF-Token.

Vertrauenswürdige Proxies (AP-5): `TRUSTED_PROXIES` (kommasepariert) legt
fest, welche Reverse-Proxies `X-Forwarded-For` setzen dürfen. Standard ist
leer – client-seitig gesendete IP-Header werden nicht blind vertraut.

Deployment-Check (AP-1): `php bin/console app:deployment:check` verifiziert
`APP_ENV=prod`, `APP_DEBUG=0` und alle Pflicht-Secrets; bei
Fehlkonfiguration kontrollierter Abbruch (Exit-Code 1) ohne Ausgabe von
Secret-Werten.

Backup/Restore (AP-2): `scripts/db/backup.sh` (pg_dump, Custom-Format) und
`scripts/db/restore.sh`; Echtausführung des Restore-Tests ist
Betreiber-Aufgabe (`docs/FINAL_TASKS_HUMAN.md`, H-5).

Geplant / Roadmap: Cookie-Consent, Monitoring (GlitchTip/Sentry,
Betreiber-Entscheidung Self-Hosted vs. SaaS, AP-11).
Rechtstexte vor Livegang fachkundig prüfen (Betreiber, `docs/FINAL_TASKS_HUMAN.md`, H-3).
