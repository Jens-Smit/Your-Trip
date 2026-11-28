# Datenmodell

## Entitäten

### Identität
- `User` (E-Mail unique, gehashtes Passwort, Rollen)

### Destination und Orte
- `Destination` (inkl. Provenance: Quelle, Quell-URL, Lizenz, letzter Import; Slug unique, Name, Land, Tagline, Beschreibung, beste Reisezeit, empfohlene Aufenthaltsdauer, Published-Flag)
- `Place` (inkl. Provenance; Slug unique, Destination-FK, Kategorie, Beschreibung, Lat/Lon, empfohlene Besuchsdauer, Preisniveau, Published-Flag)

### Reiseplanung
- `TripPlanningSession` (zusätzlich KI-Nutzung: `used_ai`, `ai_model`, `ai_duration_ms`, `ai_status`, `ai_error`) (Token unique, Destination-Slug, JSON-Payload, Status `generating|completed|failed`, Warnungen JSON, Trip-FK optional)
- `Trip` (Titel, User-FK optional, Destination-FK, Status, Start/Ende, Reisende, Budget in Minor-Units + Währungscode, Notizen)
- `TripDay` (Trip-FK, Tagesindex, Datum)
- `TripActivity` (TripDay-FK, Place-FK optional, Titel, Beschreibung, Start in Minuten ab Mitternacht, Dauer, geschätzte Kosten in Minor-Units)

### Affiliate
- `AffiliatePartner` (Name, Netzwerk, Katalog-Schlüssel, Registrierungs-URL, erlaubte Hosts als JSON-Allowlist, verifizierte Netzwerk-Hosts als JSON, Status-Enum `App\Affiliate\PartnerStatus`, Statusgrund, nicht-geheime Einstellungen als JSON, verschlüsselte Credentials, Credentials-vollständig-Flag, Link-Modus, Testlink + Zeitstempel, Freigabe-/Aktivierungs-/Prüf-/Sync-Zeitstempel, letzter Fehler, aktiv)
- `AffiliateOffer` (Partner-FK, Titel, Kategorie, kanonische Ziel-URL, generierte Affiliate-URL, Linktyp, Builder-Version, Sub-ID, Link-Prüfzeitpunkt, Destination-FK optional, Place-FK optional, Markt, Tags JSON, Ablaufdatum, aktiv)
- `AffiliateClick` (Angebot-FK, Zeitpunkt) – datensparsam, keine IPs/Referrer
- `AffiliateAuditLog` (Partner-FK optional, Angebot-FK optional, Aktion, JSON-Details ohne Secrets, Akteur-E-Mail, Zeitpunkt)
- `messenger_messages` (Doctrine-Transport für asynchrone Reisegenerierung; angelegt über Migration `Version20260201120000`)
- `user_token` (Einmal-Tokens für E-Mail-Verifikation/Passwort-Reset: Zweck, Selector, SHA-256-Token-Hash, Ablauf- und Nutzungszeit; Migration `Version20260301120000`)

## Regeln (aus dem Entwicklungsplan, Abschnitt 9)

- Geldbeträge als Integer in Kleinsteinheiten + Währungscode, nie als Float.
- Zeitzonen: alle Zeitpunkte `DateTimeImmutable` in UTC.
- Besitz: Trips sind nur für den Besitzer sichtbar (`TripVoter`).
- KI-Ausgaben werden über Session-Warnungen versioniert und transparent gespeichert.
- Unsichere Angaben (Dauer, Kosten) sind im UI als Schätzung gekennzeichnet.
- Anonyme Planungssitzungen sind über einen 64-Zeichen-Token adressiert und
  zeitlich begrenzt; Lösch-/Retention-Job siehe ROADMAP.
- Koordinaten aktuell als Float; für räumliche Suchen ist PostGIS geplant
  (Migration dokumentiert folgen).
- Schema-Änderungen laufen über Doctrine-Migrationen (`migrations/`).

### Migrationen (Reihenfolge)

1. `Version20260101000000` – Initialschema
2. `Version20260201120000` – Affiliate-Onboarding, Messenger-Tabelle
3. `Version20260301120000` – Account-Tokens, E-Mail-Verifikation, KI-Nutzungsprotokollierung, Provenance-Felder

CI migriert und validiert jede leere PostgreSQL-Datenbank; Migrationen gegen
eine bestehende Produktivdatenbank sind vor dem Deployment an einer Kopie zu
testen (Backup siehe README).
