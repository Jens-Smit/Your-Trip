# Automatischer Destination-Aufbau

YourTrip baut seine geografische und touristische Datenbasis automatisch auf
und auf dem Laufenden. Eine manuelle CSV-Pflege ist **keine** Voraussetzung;
CSV-Import/-Export sind optionale Betreiber-Werkzeuge im Admin-Bereich.

## Architektur (modularer Monolith, Ports & Adapter)

```
GeoNames (CC BY 4.0)             OpenStreetMap/Overpass (ODbL)
        │                                  │
 App\Geo\GeoNamesGateway          App\Tourism\OverpassGateway
        │                                  │
        └── Fallback bei Fehler            └── Fallback bei Fehler
        │                                  │
 App\Geo\PhotonGateway       App\Tourism\PhotonTourismGateway
        │                                  │
 GeoDataGatewayInterface     TourismDataGatewayInterface (Ports)
        │                                  │
 App\Geo\GeoImportService    App\Tourism\DestinationEnrichmentService
        │                                  │
 ImportGeoHierarchyMessage /          EnrichDestinationMessage
 ImportCountryMessage                           │
        └──────────── Symfony Messenger (async, Retries, failed-Transport)
```

- **Geo-Import** (`App\Geo`): Länder, Regionen (ADM1/ADM2), Städte und
  Gemeinden. Jede Stadt wird zur `Destination` inkl. Koordinaten,
  Land-/Regions-Zuordnung und `DataSource`. Der Bulk-Import bleibt bei
  GeoNames; Photon wird ausschließlich für einzelne On-Demand-Suchen
  verwendet, wenn GeoNames einen `GeoImportException`-Fehler meldet.
- **Photon-Ziele**: Photon liefert OpenStreetMap-IDs, keine GeoNames-IDs.
  Diese Ziele erhalten deshalb `geonamesId = null` und die Quelle
  `openstreetmap`; eine OSM-ID wird niemals als GeoNames-ID gespeichert.
  Wiederholte Importe ohne GeoNames-ID werden über Name und Land
  zusammengeführt.
- **Tourismus-Anreicherung** (`App\Tourism`): POIs (Sehenswürdigkeiten,
  Museen, Freizeitparks, Strände ...), Unterkünfte und Aktivitäten werden
  bedarfsgerecht über Overpass nachgeladen. Bei einem Overpass-Fehler
  übernimmt Photon `/reverse` mit denselben OSM-Kategorien und normalisierten
  IDs (`node/…`, `way/…`, `relation/…`). Eine fünfminütige Sperre vermeidet
  wiederholte Aufrufe einer gerade ausgefallenen Primärquelle.
- **Affiliate-Zuordnung** (`App\Service\Affiliate\AccommodationOfferMatcher`):
  Unterkünfte werden mit aktiven Partner-Angeboten abgeglichen; fehlende
  Angebote blockieren niemals Planung oder Anzeige.
- **DestinationResolver** (`App\Geo\DestinationResolver`): Freitextsuche im
  Planungs-Wizard ("Lübeck") – findet oder erstellt die Destination on demand
  und stößt die asynchrone Anreicherung an. Die Planung wartet nicht auf den
  Import.

## Datenmodell

| Entität | Rolle |
|---|---|
| `DataSource` | Datenquelle mit Lizenz, Attribution, Nutzungsbedingungen, letztem Lauf |
| `Country` | Land (ISO-Code unique, GeoNames-ID, Koordinaten) |
| `Region` | Verwaltungsregion (Bundesland/Provinz: `admin1`, Landkreis: `admin2`), optional mit Parent-Region |
| `Destination` | Reiseziel; erweitert um Koordinaten, GeoNames-ID, Land/Region, `DataSource`, Sync-/Anreicherungs-Zeitstempel und `manualOverride` |
| `Place` | Touristischer POI (PointOfInterest); erweitert um externe ID, `DataSource`, Sync-Zeitstempel und `manualOverride` |
| `Accommodation` | Unterkunft (Hotel, Hostel, Camping ...) mit externer ID und Quelle |
| `Activity` | Aktivität/Ausflugsziel mit externer ID und Quelle |
| `GeoImportRun` | Protokoll jedes Imports/Anreicherungslaufs (Scope, Quelle, Betreff, Status, Zähler, Fehler, Zeitstempel) |
| `AffiliateOffer` | zusätzlich verknüpfbar mit `Accommodation` |

Duplikatschutz: Importe arbeiten idempotent – Lookup über `DataSource` +
externe ID (GeoNames-ID bzw. OSM-Element-ID), eindeutige Indizes auf
`geonamesId`, Slug mit Kollisions-Suffix. Bei On-Demand-Zielen ohne
GeoNames-ID dient die Kombination aus Name und Land als Fallback-Schlüssel.
Datensätze mit `manualOverride = true` werden von automatischen Importen nie
überschrieben.

## Datenquellen & Lizenzen

| Quelle | Lizenz | Attribution (in `DataSource` gespeichert) |
|---|---|---|
| GeoNames Web-Services (`searchJSON`, `childrenJSON`) | CC BY 4.0 | `Geonames data (c) GeoNames, CC BY 4.0` – https://www.geonames.org/ |
| OpenStreetMap via Overpass API oder Photon | ODbL 1.0 | `(c) OpenStreetMap contributors, ODbL` – https://www.openstreetmap.org/copyright |
| Wikidata | CC0 | geprüft und als weitere Quelle andockbar (neuer `GeoDataGatewayInterface`/`TourismDataGatewayInterface`-Adapter) |

Es werden ausschließlich in der Quelle vorhandene Fakten importiert: keine
erfundenen Öffnungszeiten, Preise oder Verfügbarkeiten. Automatisch
angelegte Destinationen tragen einen neutralen Text und keine
erfundenen Beschreibungen.

## Betrieb

### Umgebung

- `GEONAMES_USERNAME` – Benutzername des vorhandenen kostenlosen
  GeoNames-Accounts (https://www.geonames.org/login). Ohne Username wirft
  der Gateway eine nicht-retrybare `GeoImportException` und Messenger
  wiederholt die Anfrage nicht; die einzelne On-Demand-Suche läuft dann
  über den Photon-Fallback. Ein Länder-/Regions-/Städte-Bulkimport ist
  ohne GeoNames nicht möglich (Photon ist kein Bulk-Ersatz).
- `GEONAMES_MAX_REQUESTS_PER_HOUR` – geteiltes Stundenbudget (Standard 900
  von maximal 1.000 Credits/Stunde des kostenlosen Dienstes), das über den
  cache-basierten `geonames_hourly_limiter` für alle Worker und Prozesse
  gilt. Zusätzlich liegt zwischen zwei Requests ein Mindestintervall von
  3.600 ms (`app.geonames.min_request_interval_ms`).
- `GEO_MIN_CITY_POPULATION` – Mindest-Einwohnerzahl des Stadtimports
  (Standard 15.000). Für breitere Abdeckung kann ein kleinerer Wert (z. B.
  5.000) evaluiert werden; Datenmenge, Importdauer und Credit-Kosten
  steigen. Kleinere Orte werden bewusst nicht vollständig importiert.
- `OVERPASS_MAX_REQUESTS_PER_HOUR` – geteiltes Overpass-Stundenbudget
  (Standard 300) über den cache-basierten `overpass_hourly_limiter`;
  Erschöpfung pausiert die Anreicherung bis zum nächsten Stundenfenster
  statt sie durch Messenger-Retries zu verstärken.
- `OVERPASS_ENDPOINT` – Overpass-Endpoint (Standard:
  `https://overpass-api.de/api/interpreter`).
- `PHOTON_BASE_URL` – optionaler Photon-Endpoint (Standard:
  `https://photon.komoot.io`). Der öffentliche Dienst ist nur für die
  bedarfsgesteuerte Einzel- und Umkreissuche vorgesehen, nicht für
  Bulk-Importe; die Anwendung drosselt Anfragen zusätzlich.

### Konfigurierbare Parameter (`config/services.yaml`)

| Parameter | Standard | Bedeutung |
|---|---|---|
| `app.geonames.min_request_interval_ms` | 1200 | Rate-Limit GeoNames |
| `app.overpass.min_request_interval_ms` | 2000 | Rate-Limit Overpass |
| `app.photon.min_request_interval_ms` | 1200 | Rate-Limit Photon |
| `app.geo.default_min_city_population` | 15000 | Mindest-Einwohnerzahl für Destinationen |
| `app.geo.import_admin2` | false | zusätzliche ADM2-Importe (Landkreise) |
| `app.enrich.ttl_days` | 30 | Aktualisierungsintervall für touristische Inhalte |
| `app.enrich.max_items_per_type` | 50 | Batch-Größe je Inhaltstyp |
| `app.enrich.search_radius_meters` | 15000 | Suchradius um die Destination |

### Commands

```bash
php bin/console app:geo:import                 # Europa-Import (Dispatch an Messenger)
php bin/console app:geo:import --country=DE   # einzelnes Land als Batch
php bin/console app:destination:enrich luebeck [--force]
```

Regelmäßige Aktualisierungen: `app:geo:import` per Cron/Scheduler
dispatchen; die Worker (`messenger:consume async`) verarbeiten die Batches.
Fehlgeschlagene Nachrichten landen wie bisher im `failed`-Transport
(`messenger:failed:show|remove|retry`), zusätzlich wird jeder Lauf in
`GeoImportRun` protokolliert und kann im Admin erneut gestartet werden.

### Admin (Destination-Manager, nur `ROLE_ADMIN`)

`/admin/destinations`:

- Länder/Regionen/Destinationen durchsuchen und einsehen (inkl. Quelle,
  GeoNames-ID, Sync-/Anreicherungs-Zeitpunkt, `manualOverride`).
- Europa-Import oder Einzel-Land-Import starten.
- Importläufe mit Status, Zählern und Fehlern einsehen; fehlgeschlagene
  Läufe erneut starten.
- POIs, Unterkünfte, Aktivitäten und Affiliate-Zuordnungen prüfen.
- Anreicherung pro Destination manuell anstoßen.
- Duplikate zusammenführen (Orte, Unterkünfte, Aktivitäten, Angebote und
  Reisen werden verschoben).
- CSV-Export und optionaler CSV-Import (Kopfzeile:
  `slug,name,country,latitude,longitude,tagline,description,best_season,recommended_stay_days`);
  Importe setzen `manualOverride` und schützen so manuelle Daten.

## Reiseplanung

`PlanController` nutzt den `DestinationResolver`: Freitext-Eingabe wird
über die bestehende Destination-Suche, sonst über die GeoNames-Suche
aufgelöst; bei einem GeoNames-Fehler wird Photon verwendet. Unbekannte
Destinationen werden angelegt und asynchron angereichert. Stehen (noch)
keine touristischen Daten bereit, funktioniert die Planung weiterhin – die
KI erhält nur tatsächlich vorhandene Daten.

## Öffentliche Suche ohne KI (API-Datenbestand)

Reiseziele und Aktivitäten sind vollständig ohne KI durchsuchbar – die
Seiten greifen auf den über GeoNames und OpenStreetMap (Overpass/Photon)
aufgebauten Datenbestand zu:

- `/destinations?q=&country=` – Volltextsuche (Name, Slug, Tagline, Land)
  mit Land-Filter (`DestinationRepository::searchPublished`). Bleibt die
  lokale Suche ohne Treffer, wird das Reiseziel on demand über die
  GeoNames-API oder bei deren Ausfall über Photon gesucht
  (`DestinationResolver`), angelegt und asynchron angereichert – Rate-Limit
  20 Suchen/Stunde je IP.
- `/activities?q=&destination=` – Aktivitätensuche über alle Destinationen
  (`ActivityRepository::search`), optional auf ein Reiseziel begrenzt. Bei
  einem exakten vorhandenen Destination-Namen wird auch ohne `destination`
  eine fällige Anreicherung angestoßen; beliebige Suchbegriffe legen keine
  neuen Destinationen an.
- Lizenzfreie Bilder: `DestinationImageService` holt fehlende Bilder
  on demand über `WikimediaCommonsGateway` (Lizenz + Attribution werden
  gemeinsam gespeichert und angezeigt); `/destinations` und die
  Detailseite nutzen denselben Mechanismus wie die Startseite.

## Frontend (Tailwind CSS)

`public/css/app.css` wird aus `assets/tailwind/source.css` gebaut:
`scripts/build-css.sh` (Tailwind-CSS-v4-Standalone-CLI, kein Node-Build).
Alle bestehenden Template-Klassen sind als `@layer components` abgebildet.
