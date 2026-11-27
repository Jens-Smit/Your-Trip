# Sicherheit

Umgesetzte Anforderungen (Entwicklungsplan, Abschnitt 13):

- Passwörter: Symfony Password-Hasher (argon2id/bcrypt auto), Mindestlänge 12.
- CSRF: aktiviert; alle zustandsändernden POST-Aktionen (Speichern, Aktivität
  hinzufügen/entfernen, Companion, Logout) tragen und prüfen einen eigenen
  CSRF-Token; ungültige Tokens führen zu HTTP 403.
- Zugriffskontrolle: `/trips*` nur für `ROLE_USER` (Firewall), Trip-Zugriff
  zusätzlich über `TripVoter` (Besitzprüfung) – auch für Einzelzugriffe.
- Offene Redirects: Affiliate-Redirects nur über gespeicherte Ziel-URL,
  HTTPS-Pflicht und Host-Allowlist des Partners (`AffiliateRedirectResolver`);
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
