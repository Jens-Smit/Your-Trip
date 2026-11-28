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
- KI-Ausgaben werden strukturell validiert, bevor Daten persistiert werden.
- Validierung aller Nutzereingaben (Validator-Constraints + Form-Types);
  manuelle POST-Parameter laufen über validierte DTOs (`TripActivityInput`).
- Anonyme Planungssitzungen über 64-Zeichen-Zufallstoken, keine Sequential-IDs;
  Tokens laufen nach 48 Stunden ab (HTTP 404 danach), Antworten mit
  `Cache-Control: no-store` und `Referrer-Policy: no-referrer`.
- Rate Limiting: cache-basiert für den Plan-Wizard (20/Fenster), den
  Companion und den Affiliate-Redirect (`/out/affiliate/{id}`,
  60 Anfragen/Stunde). Login: `login_throttling` mit 5 Versuchen pro 15
  Minuten je Benutzername und IP (`src/Security/LoginRateLimiter.php`);
  Registrierung: 5 Registrierungen pro Stunde und IP. Überschreitung wird
  mit HTTP 429 bzw. einer allgemeinen Fehlermeldung beantwortet (AP-5).
- Secrets: keine produktiven Secrets im Repository oder Docker-Image;
  `APP_SECRET`, `DATABASE_URL` etc. werden ausschließlich zur Laufzeit injiziert.
- Bereinigung: `app:planning-sessions:purge` löscht abgelaufene anonyme
  Planungssitzungen inklusive nicht gespeicherter Entwürfe.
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
