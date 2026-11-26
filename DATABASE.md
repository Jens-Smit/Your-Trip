# Datenmodell

## Entitäten

### Identität
- `User` (E-Mail unique, gehashtes Passwort, Rollen)

### Destination und Orte
- `Destination` (Slug unique, Name, Land, Tagline, Beschreibung, beste Reisezeit, empfohlene Aufenthaltsdauer, Published-Flag)
- `Place` (Slug unique, Destination-FK, Kategorie, Beschreibung, Lat/Lon, empfohlene Besuchsdauer, Preisniveau, Published-Flag)

### Reiseplanung
- `TripPlanningSession` (Token unique, Destination-Slug, JSON-Payload, Status `generating|completed|failed`, Warnungen JSON, Trip-FK optional)
- `Trip` (Titel, User-FK optional, Destination-FK, Status, Start/Ende, Reisende, Budget in Minor-Units + Währungscode, Notizen)
- `TripDay` (Trip-FK, Tagesindex, Datum)
- `TripActivity` (TripDay-FK, Place-FK optional, Titel, Beschreibung, Start in Minuten ab Mitternacht, Dauer, geschätzte Kosten in Minor-Units)

### Affiliate
- `AffiliatePartner` (Name, erlaubte Hosts als JSON-Allowlist, aktiv)
- `AffiliateOffer` (Partner-FK, Titel, Kategorie, Ziel-URL, aktiv)
- `AffiliateClick` (Angebot-FK, Zeitpunkt) – datensparsam, keine IPs/Referrer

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
