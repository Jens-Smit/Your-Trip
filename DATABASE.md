# Datenmodell

## Entitäten

### Identität
- `User` (E-Mail unique, gehashtes Passwort, Rollen)

### Destination und Orte
- `Destination` (Slug unique, Name, Land, Tagline, Beschreibung, beste Reisezeit, empfohlene Aufenthaltsdauer, Published-Flag; ausserdem Geo-Koordinaten, GeoNames-ID unique, Einwohner, Country-FK, Region-FK, DataSource-FK, Sync-/Anreicherungs-Zeitstempel, `manualOverride`-Flag) - siehe `docs/DESTINATIONS.md`
- `Place` (Slug unique, Destination-FK, Kategorie, Beschreibung, Lat/Lon, empfohlene Besuchsdauer, Preisniveau, Published-Flag; ausserdem externe ID, DataSource-FK, Sync-Zeitstempel, `manualOverride`-Flag)
- `Country` (ISO-Code unique, Name, GeoNames-ID, Koordinaten, DataSource-FK, Sync-Zeitstempel)
- `Region` (Country-FK + Code unique je Land, Name, Typ `admin1|admin2`, GeoNames-ID, Koordinaten, Parent-Region-FK, DataSource-FK)
- `Accommodation` (Destination-FK, externe ID, DataSource-FK, Name, Typ, Lat/Lon, Adresse, `manualOverride`, Sync-Zeitstempel)
- `Activity` (Destination-FK, externe ID, DataSource-FK, Name, Kategorie, Lat/Lon, `manualOverride`, `published`, Sync-Zeitstempel)
- `DataSource` (Schluessel unique, Name, Lizenz, Attribution, Nutzungsbedingungen, letzter Lauf)
- `GeoImportRun` (Scope `continent|country|enrich`, Quelle, Betreff, Status `running|completed|failed`, Zaehler fuer Laender/Regionen/Staedte/POIs/Unterkuenfte/Aktivitaeten, Fehler, JSON-Detail, Start/Ende)

### Reiseplanung
- `TripPlanningSession` (Token unique, Destination-Slug, JSON-Payload, Status `generating|completed|failed`, Warnungen JSON, Trip-FK optional)
- `Trip` (Titel, User-FK optional, Destination-FK, Status, Start/Ende, Reisende, Budget in Minor-Units + Währungscode, Notizen)
- `TripDay` (Trip-FK, Tagesindex, Datum)
- `TripActivity` (TripDay-FK, Place-FK optional, Titel, Beschreibung, Start in Minuten ab Mitternacht, Dauer, geschätzte Kosten in Minor-Units)

### Affiliate
- `AffiliatePartner` (Name, Netzwerk, Katalog-Schlüssel, Registrierungs-URL, erlaubte Hosts als JSON-Allowlist, verifizierte Netzwerk-Hosts als JSON, Status-Enum `App\Affiliate\PartnerStatus`, Statusgrund, nicht-geheime Einstellungen als JSON, verschlüsselte Credentials, Credentials-vollständig-Flag, Link-Modus, Testlink + Zeitstempel, Freigabe-/Aktivierungs-/Prüf-/Sync-Zeitstempel, letzter Fehler, aktiv)
- `AffiliateOffer` (Partner-FK, Titel, Kategorie, kanonische Ziel-URL, generierte Affiliate-URL, Linktyp, Builder-Version, Sub-ID, Link-Prüfzeitpunkt, Destination-FK optional, Place-FK optional, Accommodation-FK optional, Markt, Tags JSON, Ablaufdatum, aktiv)
- `AffiliateClick` (Angebot-FK, Zeitpunkt) – datensparsam, keine IPs/Referrer
- `AffiliateAuditLog` (Partner-FK optional, Angebot-FK optional, Aktion, JSON-Details ohne Secrets, Akteur-E-Mail, Zeitpunkt)
- `messenger_messages` (Doctrine-Transport für asynchrone Reisegenerierung; angelegt über Migration `Version20260201120000`)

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

## Geplante Erweiterungen (docs/AI_AGENT_TASKPLAN.md)

- `AffiliateOffer`: optionales Reisezeitraum-/Saison-Feld (AP-8) – mit Doctrine-Migration.
- KI-Nutzungserfassung je Generierung (Modell, Ergebnisstatus, Laufzeit, `token_usage`, Fallback-Nutzung) (AP-3) – mit Migration.
- Konto-Funktionen (E-Mail-Verifikation, Passwort-Reset, Datenexport, Kontolöschung) erweitern `User` und erzeugen abbhängige Entitäten (AP-6) – mit Migration.

## Backup und Restore (AP-2)

- Backup: `DATABASE_URL="postgresql://..." ./scripts/db/backup.sh [zielordner]`
  erzeugt einen pg_dump im Custom-Format unter `var/backups/` (Standard).
- Restore: `./scripts/db/restore.sh <datei.dump>` (Ziel-Datenbank muss leer
  sein) oder `./scripts/db/restore.sh <datei.dump> --fresh` (Ziel-Datenbank
  wird gelöscht und neu angelegt – destruktiv, nur nach Freigabe).
- Backups niemals im Repository speichern; Zugriff und Verschlüsselung sind
  Betreiber-Aufgaben. Die Echtausführung eines Restore-Tests obliegt dem
  Betreiber (`docs/FINAL_TASKS_HUMAN.md`, H-5).
- Integrationstests laufen in CI zusätzlich gegen PostgreSQL
  (Job `postgres-integration`, Datenbank `yourtrip_test`); PHPUnit lokal
  bleibt bei SQLite.

## Migration Version20260401120000

Account-Tokens (Verifikation/Passwort-Reset, nur Hashes, nullable),
`ai_generation_usage` (KI-Nutzungserfassung, AP-3) und
`affiliate_offer.travel_season` (AP-8). Alle Spalten nullable bzw. mit
sicheren Defaults; Bestandsdaten bleiben unberührt. `down()` entfernt
alle Änderungen wieder.

## Migration Version20260501120000

`trip_planning_session.used_ai` (AP-3): transparentes Kennzeichen, ob der
Entwurf mit KI-Unterstuetzung entstand, damit Fallback-Ergebnisse in der UI
als solche gekennzeichnet werden. `BOOLEAN NOT NULL DEFAULT false`;
Bestandsdaten bleiben unberuehrt. `down()` entfernt die Spalte wieder.

## Bestandsmigration-Test und Rollback-Strategie (AP-2)

Bestandsmigration-Test: `tests/Functional/MigrationFromPreviousReleaseTest.php`
migriert in der CI-Integration (`postgres-integration`) eine Datenbank mit
dem vorherigen Release-Schema (Version20260201120000) inkl. Bestandsdaten
auf den aktuellen Stand und prueft, dass Bestandszeilen erhalten bleiben und
neue Spalten sichere Defaults haben. Auf SQLite wird der Test geskippt, da
die Migrationen PostgreSQL-spezifisches SQL verwenden.

Rollback-Strategie (forward-only, produktionsreif dokumentiert):

1. Migrationen sind vorwaertsgerichtet: `down()` existiert fuer die
   Entwicklung, wird aber in der Produktion nicht planmaessig ausgefuehrt.
2. Vor jedem Deployment: Backup ueber `scripts/db/backup.sh` (pg_dump,
   Custom-Format). Deployment nur mit frischem, geprueftem Backup.
3. Rollback auf einen frueheren Stand = Restore des Backups mit
   `scripts/db/restore.sh <datei.dump> --fresh` (destruktiv; nur nach
   Freigabe durch den Betreiber, siehe FINAL_TASKS_HUMAN H-5).
4. Fehlerhafte Migration (z. B. abgebrochen): Forward-Fix bevorzugen -
   neue korrigierende Migration nachlegen, statt `down()`. Doctrine
   markiert Migrationen in der Tabelle `doctrine_migration_versions`.
5. Restore-Echtest (Backup einspielen, Anwendung verifizieren) ist eine
   Betreiberaufgabe (H-5) und vor jedem Livegang einmalig auszufuehren.
