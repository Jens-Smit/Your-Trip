# Sicherheit

Umgesetzte Anforderungen (Entwicklungsplan, Abschnitt 13):

- Passwörter: Symfony Password-Hasher (argon2id/bcrypt auto), Mindestlänge 12.
- CSRF: aktiviert; Login-Form mit CSRF-Token, Formulare via Symfony Forms.
- Zugriffskontrolle: `/trips*` nur für `ROLE_USER` (Firewall), Trip-Zugriff
  zusätzlich über `TripVoter` (Besitzprüfung) – auch für Einzelzugriffe.
- Offene Redirects: Affiliate-Redirects nur über gespeicherte Ziel-URL,
  HTTPS-Pflicht und Host-Allowlist des Partners (`AffiliateRedirectResolver`).
- KI-Ausgaben werden strukturell validiert, bevor Daten persistiert werden.
- Validierung aller Nutzereingaben (Validator-Constraints + Form-Types).
- Anonyme Planungssitzungen über 64-Zeichen-Zufallstoken, keine Sequential-IDs.
- Affiliate-Klicks werden datensparsam (ohne IP, ohne Referrer) protokolliert.

Geplant / Roadmap: Rate Limiting für Login und KI-Endpunkte, Cookie-Consent,
Datenexport/-Löschung, Sitzungs-Retention für anonyme Planungen, Monitoring
(GlitchTip), Backup-/Restore-Tests. Rechtstexte vor Livegang fachkundig prüfen.
