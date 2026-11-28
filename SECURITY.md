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
- Login mit Symfony `login_throttling` (10 Versuche/30 Min. je Benutzer+IP),
  Registrierung, Passwort-Reset und Konto-Verifizierung rate-limitiert;
  Passwort-Reset-Antworten sind generisch und verraten keine existierenden
  Konten; Account-Tokens sind einmalig, 60 Minuten gültig und nur als
  SHA-256-Hash gespeichert;
- Kontolöschung erfordert Passwort-Bestätigung + CSRF und entfernt alle
  abhängigen personenbezogenen Daten (Reisen, Tagespläne, Aktivitäten,
  Token, Akteur-E-Mails im Audit-Log);
- Admin-Bereiche (`/admin/affiliate`, `/admin/content`) nur für `ROLE_ADMIN`, alle Aktionen mit CSRF;
  Statuswechsel und Konfigurationsänderungen werden im Audit-Log
  (`AffiliateAuditLog`) ohne Secrets protokolliert.
  Route nur per GET erreichbar.
- KI-Ausgaben werden strukturell validiert, bevor Daten persistiert werden.
- Validierung aller Nutzereingaben (Validator-Constraints + Form-Types);
  manuelle POST-Parameter laufen über validierte DTOs (`TripActivityInput`).
- Anonyme Planungssitzungen über 64-Zeichen-Zufallstoken, keine Sequential-IDs;
  Tokens laufen nach 48 Stunden ab (HTTP 404 danach), Antworten mit
  `Cache-Control: no-store` und `Referrer-Policy: no-referrer`.
- Rate Limiting: cache-basiert für den Plan-Wizard und den Companion.
- Secrets: keine produktiven Secrets im Repository oder Docker-Image;
  `APP_SECRET`, `DATABASE_URL` etc. werden ausschließlich zur Laufzeit injiziert.
- Bereinigung: `app:planning-sessions:purge` löscht abgelaufene anonyme
  Planungssitzungen inklusive nicht gespeicherter Entwürfe.
- Health/Readiness: `/health` und `/health/ready` (Datenbank-Check).
- Affiliate-Klicks werden datensparsam (ohne IP, ohne Referrer) protokolliert.

Geplant / Roadmap: Cookie-Consent, Datenexport/-Löschung, Monitoring
(GlitchTip), Backup-/Restore-Tests. Rechtstexte vor Livegang fachkundig prüfen.
