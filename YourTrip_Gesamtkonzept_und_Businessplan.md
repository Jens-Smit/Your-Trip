# YourTrip – Gesamtkonzept und Businessplan

**Unternehmen / Produkt:** YourTrip  
**Webprojekt:** your-trip.eu  
**Dokumenttyp:** Produktkonzept, Geschäftsmodell und Businessplan  
**Planungshorizont:** 36 Monate ab kommerziellem Start  
**Version:** 1.1 – Arbeits- und Planungsfassung, verifiziert gegen den Repository-Stand `Jens-Smit/Your-Trip`, Branch `main`, Commit `51c43a3`  
**Stand:** 28. November 2026

> **Wichtiger Hinweis:** Dieser Businessplan verbindet die Produkt- und Entwicklungsunterlagen des Repositorys mit einem darauf aufbauenden Geschäfts- und Finanzmodell. Alle technischen Aussagen zum Entwicklungsstand wurden am 28. November 2026 gegen das Live-Repository verifiziert (maßgeblich: `feature-status.md`, `ROADMAP.md`, `README.md`, `ARCHITECTURE.md`, `AI_ARCHITECTURE.md`, `composer.json`, `docs/AI_AGENT_TASKPLAN.md`, `docs/FINAL_TASKS_HUMAN.md`). Finanzzahlen, Preise, Nutzerziele und Konversionsraten, die nicht bereits verbindlich festgelegt wurden, sind ausdrücklich als Planungsannahmen gekennzeichnet. Sie sind vor einer Finanzierung oder verbindlichen Unternehmensplanung mit realen Angeboten, Partnerkonditionen und Nutzungsdaten zu validieren.

---

# 1. Executive Summary

YourTrip ist eine KI-gestützte Reiseplanungs- und Organisationsplattform für Individualreisende in Europa. Nutzer können Reiseziele entdecken, individuelle Reisen planen, Reiseentwürfe bearbeiten, Reisen speichern und während der Reise auf ihre Planung sowie einen kontextbezogenen KI-Assistenten zugreifen.

Das Produkt verbindet fünf Leistungsbereiche:

1. **Inspiration:** Länder, Regionen, Städte und touristische Orte entdecken.
2. **Destination Intelligence:** Geografische Basisdaten und touristische Informationen automatisiert sammeln, strukturieren und aktuell halten.
3. **KI-Reiseplanung:** Aus Reiseziel, Zeitraum, Reisenden, Interessen, Mobilität und Budget einen strukturierten Reiseentwurf erstellen.
4. **Reiseorganisation:** Tagespläne, Aktivitäten, Karten, Favoriten und Reiseinformationen zentral verwalten.
5. **Monetarisierung:** Im kostenlosen Tarif gekennzeichnete Affiliate-Angebote anzeigen. Bezahlte Tarife bieten ein werbe- und affiliatefreies Nutzungserlebnis sowie höhere KI-Kontingente.

YourTrip verkauft in der ersten Produktphase keine eigenen Pauschalreisen und wickelt keine Reisebuchungen selbst ab. Buchungen und Zahlungen für Hotels, Aktivitäten, Flüge oder Mietwagen erfolgen direkt bei externen Anbietern. YourTrip vermittelt über Affiliate-Links und erhält bei erfolgreichen Vermittlungen gegebenenfalls eine Provision.

## 1.1 Geschäftliche Zielsetzung

YourTrip soll als eigenständiges B2C-Digitalprodukt mit europaweiter Perspektive aufgebaut werden. Der Markteintritt erfolgt schrittweise: zunächst mit einem technisch und redaktionell beherrschbaren Angebot, anschließend mit automatisierter geografischer Abdeckung und bedarfsgerechter touristischer Datenanreicherung.

Die strategische Reihenfolge lautet:

- Erst ein zuverlässiges Consumer-Produkt veröffentlichen.
- Danach Datenabdeckung, Partnerintegration und Nutzerbindung ausbauen.
- Anschließend bezahlte Tarife und Affiliate-Umsätze optimieren.
- B2B-Funktionen erst in einer späteren Phase bewerten und entwickeln.

## 1.2 Geschäftsmodell auf einen Blick

| Bestandteil | Ausgestaltung |
|---|---|
| Zielgruppe | Einzelreisende, Paare, Familien und kleine Reisegruppen |
| Kernmarkt | Europa |
| Primäres Produkt | Webbasierte KI-Reiseplanung und Reiseorganisation |
| Kostenloser Tarif | Kostenlose Basisnutzung mit gekennzeichneten Affiliate-Angeboten |
| Plus-Tarif | Bezahltes Abo, höhere KI-Kontingente, keine Affiliate-Angebote |
| Pro-Tarif | Bezahltes Abo mit erweiterten KI-Kontingenten und Funktionen, keine Affiliate-Angebote |
| Affiliate-Erlöse | Unterkünfte, Aktivitäten, Touren, Tickets, Mobilität und weitere Reiseprodukte |
| Zahlungsanbieter | Mollie vorgesehen |
| Monitoring | GlitchTip vorgesehen |
| Technische Basis | Symfony 7.4 LTS, PHP 8.4, Twig, Doctrine ORM 3, PostgreSQL 16, Symfony Messenger (Doctrine-Transport); Symfony AI Bundle derzeit mit OpenAI-Plattform-Bridge, geplanter Wechsel zu Mistral Small und Mistral Medium (Abschnitt 10.7) |
| Phase 2 | Prüfung ergänzender B2B-Angebote und möglicher Anbindung an VisionGastro.de/GastroOS-MCP; nicht Bestandteil des B2C-Release-1-Umsatzplans |

---

# 2. Ausgangslage und Entwicklungsstand

Das Repository `Jens-Smit/Your-Trip` enthält bereits eine erhebliche, getestete technische Grundlage. Die folgende Bestandsaufnahme wurde am 28. November 2026 gegen den Live-Stand des Branch `main` (Commit `51c43a3`) verifiziert. Der dauerhaft gepflegte Umsetzungsstatus liegt im Repository in `feature-status.md`; die verbindliche Arbeitsliste des Coding-Agenten liegt in `docs/AI_AGENT_TASKPLAN.md` (AP-1 bis AP-12), die Betreiber-Aufgaben in `docs/FINAL_TASKS_HUMAN.md` (H-1 bis H-7).

## 2.1 Laut Repository-Stand bereits umgesetzt

**Gerüst und Qualitätssicherung**
- Symfony 7.4 LTS / PHP 8.4 mit Doctrine ORM 3 und Twig
- CI-Pipeline (GitHub Actions, PHP 8.4): Composer Audit, PHPStan Level 9, PHPUnit; PHPUnit zusätzlich gegen PostgreSQL (CI-Job `postgres-integration`)
- Playwright-E2E-Tests in CI (CI-Job `e2e`): Registrierung/Login/Logout, Reise planen/speichern, Übersicht, Affiliate-Redirect-Sicherheit
- Basislayout und Templates als manuelles CSS im Farbkonzept des Plans; Tailwind-Build und Stimulus bewusst zurückgestellt (Priorität P2)

**Nutzerkonto und Reisen**
- Registrierung, Login, Logout; `TripVoter` mit 403 für fremde Reisen
- Konto-Funktionen: E-Mail-Verifikation und Passwort-Reset über Einmal-Tokens (SHA-256-Hash, 24 h/60 min TTL), Datenexport als JSON, Kontolöschung mit Passwort-Wiederholung; `symfony/mailer`, Versanddienst bleibt Betreiber-Entscheidung (H-4)
- Reiseplanungs-Wizard (5 Schritte, serverseitig validiert), anonyme Planungssitzungen (48 h Ablauf, automatische Bereinigung über `app:planning-sessions:purge`)
- Symfony AI Bundle mit OpenAI-Plattform-Bridge: Agenten `trip_planner` und `companion`; ohne API-Key deterministischer Fallback
- Asynchrone Reisegenerierung über Symfony Messenger; Produktiv-Transport Doctrine, dauerhafter Worker in `compose.yaml` inklusive `failed`-Transport
- Strukturierte Reiseentwürfe (striktes JSON, `AiTripDraftGenerator`), Plausibilitätsprüfung (`TripDraftValidator`, Haversine-Distanz), Speichern erst nach Bestätigung (`/plan/{token}/save`)
- Basisbearbeitung der Tagesplanung (Aktivitäten hinzufügen/entfernen, CSRF, serverseitige DTO-Validierung)
- Travel Companion: kontextbezogener Agent, ändert keine Pläne; CSRF, Eingabelimits (4–500 Zeichen), Rate Limit

**Destination Intelligence**
- Automatischer geografischer Basisimport Europas über GeoNames (CC BY 4.0): `app:geo:import`, idempotente Upserts, Messenger-Batches je Land, `DataSource`-Herkunft
- Bedarfsgesteuerte touristische Anreicherung über OpenStreetMap/Overpass (ODbL): `app:destination:enrich`, Frische-Fenster, POIs/Unterkünfte/Aktivitäten on demand
- Freitext-Destinationssuche im Wizard: `DestinationResolver` legt unbekannte Ziele on demand an; Planung ohne vollständige touristische Zusatzdaten möglich
- Admin-Bereich Destinationen/Places (`/admin/destinations`): Suche, Import-/Anreicherungsläufe, Retry, Duplikate-Merge, optionaler CSV-Import/-Export

**Affiliate-System**
- Partnerkatalog mit Status-Lifecycle (not_started bis active/paused/rejected/error), validierten Übergängen und Audit-Log; geführtes Onboarding, verschlüsselte Credentials (AES-256-GCM, `AFFILIATE_ENCRYPTION_KEY`, Fail-closed), Verbindungstest, Testlink, Aktivierung nur nach Betreiberbestätigung
- Travelpayouts-Adapter gegen die offizielle Links-API (HTTP-Mock-Tests; nicht als live bestätigt)
- Automatische und manuelle Linkgenerierung: deterministisch, idempotent, Host-Allowlist, CRLF-Schutz; getrennte Speicherung von Ziel-URL und Affiliate-Link
- Kontrollierter Redirect (`/out/affiliate/{id}`, HTTPS, Host-Allowlist, nur GET), datensparsames Klicktracking (keine IP, kein Referrer), Rate Limit 60/Stunde
- Affiliate-Angebote auf Destinationseiten mit Werbekennzeichnung (`rel="nofollow sponsored"`), Dublettenprüfung (Partner und Ziel-URL), Saison-Feld, Link-Health-Check (`app:affiliate:link-check`)
- `AccommodationOfferMatcher`: Affiliate-Zuordnung für Unterkünfte, nicht blockierend

**Betrieb und Sicherheit**
- Rate Limiting: Login (5/15 Min), Registrierung (5/Stunde), Plan-Wizard, Companion, Affiliate-Redirect; `TRUSTED_PROXIES` für `X-Forwarded-For`
- `AiGenerationUsage` je Generierung: Zweck, Provider, Modell, Token-Usage aus Agent-Metadaten, Laufzeit, Fallback-Nutzung (AP-3, Grundlage der KI-Kostenerfassung)
- Health-Endpunkte `/health` und `/health/ready` (DB-Check), Docker-Image mit Apache und `FallbackResource`, Deployment-Check `app:deployment:check` (prüft Pflicht-Secrets, kontrollierter Abbruch)
- Backup-/Restore-Skripte (`scripts/db/backup.sh`, `restore.sh`, pg_dump); Echtausführung des Restore-Tests obliegt dem Betreiber (H-5)
- Rechtstexte auf Basis der tatsächlichen Datenflüsse; Betreiberangaben und fachkundige Prüfung vor Livegang offen (H-3)

Der Umsetzungsstatus dieser Bereiche ist im Repository getestet oder implementiert. Das ist nicht gleichbedeutend mit einer abgeschlossenen Produktionsabnahme; der Release-Readiness-Audit im Repository führt die offenen Prüfpunkte.

## 2.2 Wesentliche Lücken vor einem öffentlichen Release

1. **Messenger-Restpunkte:** Retry-Strategie bewusst konfigurieren, Idempotenz- und Doppelzustellungstests, Queue-Überwachung, Worker-Deployment-Automatisierung (AP-11).
2. **Monitoring:** GlitchTip/Sentry ist noch nicht aufgeschaltet; Correlation-IDs, Alarmierung und Messenger-Queue-Überwachung fehlen (AP-11, Betreiber H-5).
3. **Bestandsmigration:** Migration gegen ein Datenbank-Schema eines vorherigen Releases ist zu testen und die Rollback- beziehungsweise Forward-Fix-Strategie zu dokumentieren (AP-2); ein Restore-Echtest obliegt dem Betreiber (H-5).
4. **KI-Betrieb:** Maximale Token, Wiederholungen und Kosten pro Nutzer und Zeitraum begrenzen; Fallback-Ergebnisse in der UI transparent kennzeichnen; Log-Retention und Datenminimierung in KI-Prompts umsetzen (AP-3, AP-7).
5. **Frontend:** Kartenansicht (MapLibre) und Favoriten sind nicht umgesetzt; Tailwind-Build statt manuellem CSS und Stimulus-Controller sind bewusst zurückgestellt; mobile Viewports und JS-Fehlerbehandlung im E2E-Ausbau offen (AP-9, AP-11).
6. **Geodaten:** PostGIS ist nicht integriert, Koordinaten liegen als Float-Spalten vor; Fixtures für reproduzierbare Umgebungsbefüllung offen; Luftlinien-Entfernungen dürfen nicht als bestätigte Fahrzeit dargestellt werden (AP-4, AP-10).
7. **Abrechnung:** Mollie-Integration, Webhooks, Tarifrechte, Entitlements, Upgrade/Downgrade und Kündigung sind noch nicht umgesetzt.
8. **Affiliate-Betrieb:** Partner-Onboarding ist Betreiberaufgabe (Travelpayouts priorisiert, H-1; Folgepartner Booking.com/CJ, GetYourGuide, Expedia Creator, H-2); Angebots-Feed-Import und Conversion-Import warten auf Betreiberklärungen (H-2, H-7).
9. **SEO und Barrierefreiheit:** Title/Meta, Canonical, Open Graph, robots.txt, Sitemap, 404-Seiten und Accessibility-Basics sind offen (AP-11).
10. **Recht und Datenschutz:** Impressumsangaben des Betreibers, fachkundige Prüfung der Rechtstexte, Kontaktweg für Datenschutzanfragen und Cookie-/Consent-Konzept sind offen (H-3).

**Strategische Konsequenz:** YourTrip benötigt keinen vollständigen Neubau. Die bestehende Symfony-Architektur soll weiterentwickelt werden. Vorhandene Komponenten sind zu prüfen und wiederzuverwenden.

---

# 3. Problem und Kundenbedarf

Reiseplanung ist heute über zahlreiche Anbieter und Informationsquellen verteilt. Nutzer recherchieren Destinationen, Sehenswürdigkeiten, Öffnungszeiten, Transportmöglichkeiten, Unterkünfte, Aktivitäten und Kosten auf unterschiedlichen Plattformen. Anschließend müssen sie die Informationen selbst zu einem zeitlich und geografisch plausiblen Reiseplan verbinden.

Typische Probleme:

- Informationen liegen an verschiedenen Stellen.
- Reisepläne sind häufig statisch und schwer anpassbar.
- Entfernungen und Zeitaufwand werden bei der Planung unterschätzt.
- Nutzer müssen Alternativen bei Wetteränderungen oder geänderten Interessen selbst recherchieren.
- Informationen und Buchungsangebote sind nicht mit der persönlichen Tagesplanung verbunden.
- Reiseinformationen werden über Notizen, Tabellen, Karten und Apps verteilt.
- Generische KI-Antworten können unvollständig, veraltet oder geografisch unplausibel sein.

YourTrip adressiert diese Probleme mit einem zusammenhängenden Reiseprozess und einer Datenbasis, die geografische Fakten, touristische Informationen und kommerzielle Angebote voneinander trennt.

## 3.1 Kundennutzen

YourTrip soll Nutzern helfen:

- schneller passende Reiseziele zu finden,
- aus persönlichen Präferenzen einen strukturierten Reiseentwurf zu erhalten,
- Reisezeiten und geografische Zusammenhänge besser zu berücksichtigen,
- den Reiseplan flexibel zu bearbeiten,
- Informationen an einem Ort zu speichern,
- Alternativen über den Travel Companion zu entwickeln,
- passende externe Angebote zu finden, ohne dass YourTrip selbst Reiseveranstalter wird.

---

# 4. Produktvision und Positionierung

## 4.1 Produktvision

YourTrip wird zum persönlichen digitalen Reiseplaner für Individualreisen in Europa: von der Inspiration über die Planung bis zur Organisation der Reise.

Das Produkt soll sich wie eine Kombination aus hochwertigem Travel Magazine, intelligentem Reiseplaner und persönlichem Reiseassistent anfühlen. Es darf nicht wie ein generischer Chatbot mit einer Suchmaske wirken.

**Möglicher Claim:**  
**Your journey. Your way.**

## 4.2 Produktprinzipien

- Realistische Planung vor beeindruckender KI-Demo.
- Verlässliche Daten vor erfundenen Details.
- Transparenz bei unsicheren oder nicht verifizierten Angaben.
- Nutzerkontrolle: KI-Änderungen werden vorgeschlagen und erst nach Bestätigung übernommen.
- Progressive Registrierung: Eine erste Planung soll ohne Konto möglich sein.
- Mobile-first.
- Affiliate-Angebote sind eindeutig gekennzeichnet.
- Bezahlte Tarife sind frei von Affiliate-Angeboten.
- Modulare Architektur ohne unnötige Microservices.
- Datenschutz und Datensparsamkeit von Beginn an.

## 4.3 Positionierung

YourTrip konkurriert nicht ausschließlich über die Qualität eines Sprachmodells. Der Mehrwert entsteht aus der Verbindung von:

1. strukturierter Destination- und POI-Datenbasis,
2. geografischer und zeitlicher Plausibilitätsprüfung,
3. personalisierter Reiseplanung,
4. editierbarer Reiseorganisation,
5. kontextbezogenem Travel Companion,
6. passender und transparenter Angebotsvermittlung.

---

# 5. Zielgruppen und Marktsegmentierung

## 5.1 Primäre Zielgruppen

### A. Individualreisende
Personen, die Reisen selbst zusammenstellen und mehr Flexibilität als bei Pauschalreisen wünschen.

**Bedarf:** Destinationen entdecken, Aktivitäten planen, Tagesabläufe strukturieren und Kosten einschätzen.

### B. Paare und Freunde
Kleine Gruppen mit unterschiedlichen Interessen und einem gemeinsamen Reisebudget.

**Bedarf:** Interessen zusammenführen, Alternativen vergleichen und einen gemeinsamen Plan verwalten.

### C. Familien
Familien, die Aktivitäten, Altersgruppen, Mobilität und Zeitaufwand berücksichtigen müssen.

**Bedarf:** familiengeeignete Aktivitäten, realistische Tagesplanung, Indoor-Alternativen und übersichtliche Organisation.

### D. Roadtrip- und Rundreiseplaner
Nutzer, die mehrere Orte verbinden und Fahrzeiten, Zwischenstopps und Aufenthaltsdauer berücksichtigen müssen.

**Bedarf:** geografisch sinnvolle Routen, Etappen, Übernachtungsorte und Aktivitäten entlang der Strecke.

## 5.2 Sekundäre Zielgruppen

- Wochenend- und Städtereisende
- Natur-, Wander- und Aktivurlauber
- Kultur- und Kulinarikreisende
- Reisende, die spontan Alternativen für bereits geplante Tage suchen

## 5.3 Markteintritt

Die technische Datenbasis kann europaweit angelegt werden. Marketing und Produktoptimierung sollten trotzdem schrittweise erfolgen:

1. Deutschland als erster Sprach- und Qualitätsmarkt.
2. DACH und angrenzende europäische Reiseziele.
3. Weitere europäische Länder und Sprachen nach validierter Nutzung.
4. Ausbau der europäischen Abdeckung und Internationalisierung.

Eine europaweite geografische Datenabdeckung bedeutet nicht, dass zum Start alle touristischen Inhalte Europas vollständig und redaktionell geprüft vorliegen müssen.

---

# 6. Produktumfang und Funktionsmodule

## 6.1 Discovery und Inspiration

- Landingpage
- Destination-Übersicht
- Destination-Detailseiten
- Place-Detailseiten
- Themen- und Interessenfilter
- Ähnliche Destinationen
- Saisonale Empfehlungen
- Suchfunktion
- Favoriten

## 6.2 Destination Intelligence

Ein zentraler Bestandteil des Produkts ist der automatisierte Aufbau und die Pflege der Destination-Datenbasis. Die Ebenen 1 und 2 sind im Repository bereits implementiert: GeoNames-Basisimport (CC BY 4.0), bedarfsgesteuerte OSM/Overpass-Anreicherung (ODbL), Freitext-`DestinationResolver` und der Destination-Manager im Admin-Bereich. Eine manuelle CSV-Pflege ist nicht erforderlich; der CSV-Import/-Export bleibt optionales Werkzeug.

### Ebene 1: Geografische Basisdaten

Automatischer Import von:

- Ländern
- Verwaltungsregionen
- Provinzen und Landkreisen
- Städten und Gemeinden
- Ortschaften
- Inseln
- Küstenregionen
- Gebirgen und Naturräumen
- geografischen Koordinaten
- übergeordneten geografischen Beziehungen

Mögliche Quellen: GeoNames (implementiert, CC BY 4.0), OpenStreetMap (implementiert, ODbL) und Wikidata (optional, noch nicht integriert). Vor jeder weiteren Integration sind Lizenz, Attribution, Nutzungsbedingungen, Aktualisierungsmechanismen und kommerzielle Verwendbarkeit zu prüfen.

### Ebene 2: Touristische POIs

Im Repository bedarfsgesteuert implementiert (`app:destination:enrich`, Overpass-Adapter mit Frische-Fenster). Ergänzung von:

- Sehenswürdigkeiten
- Museen
- Freizeitparks
- Stränden
- Nationalparks
- Wandergebieten
- Aussichtspunkten
- Kulturorten
- Restaurants, sofern Datenqualität und Nutzungsrechte ausreichen
- Aktivitäten und Ausflugszielen

### Ebene 3: Kommerzielle Angebote

Dynamischer Abruf beziehungsweise Import von:

- Unterkünften
- Touren
- Aktivitäten
- Tickets
- Mietwagen
- Mobilitätsangeboten
- gegebenenfalls Flügen und Transfers

Diese Ebene soll bevorzugt über zugelassene Partner-APIs, Affiliate-Netzwerke und Datenfeeds erfolgen. YourTrip darf nicht davon ausgehen, dass jeder Affiliate-Partner eine vollständige Such-API oder frei generierbare Deeplinks bereitstellt.

### Datenstrategie

- Europaweiter geografischer Grundimport.
- Touristische Anreicherung bei Bedarf.
- Wiederverwendung vorhandener Daten.
- Regelmäßige Aktualisierung nach Quelle und Datenart.
- Herkunft, Lizenz, Aktualisierungszeitpunkt und Verifikationsstatus speichern.
- Duplikate über externe IDs und Geodaten erkennen.
- Manuelle CSV-Importe als optionale Ergänzung, nicht als Voraussetzung.
- Manuelle redaktionelle Korrekturen dürfen durch spätere Imports nicht unkontrolliert überschrieben werden.

## 6.3 KI Trip Planner

Der Wizard erfasst:

1. Reiseziel oder Inspirationswunsch
2. Zeitraum oder Reisedauer
3. Anzahl und Zusammensetzung der Reisenden
4. Interessen und Reisestil
5. Budget und Mobilität

Der Planungsprozess:

1. Eingaben validieren.
2. Destination und vorhandene Places laden.
3. Fehlende touristische Daten bedarfsgerecht recherchieren.
4. Aktivitäten und Tagesstruktur vorschlagen.
5. Routen und Reisezeiten prüfen.
6. Budgetindikatoren berechnen.
7. KI-Ergebnis gegen Regeln validieren.
8. Reiseentwurf anzeigen.
9. Nutzer kann Änderungen vornehmen.
10. Erst nach Bestätigung wird der Entwurf dauerhaft gespeichert.

Die KI ist nicht die alleinige Faktenquelle. Öffnungszeiten, Preise und Verfügbarkeiten dürfen nur als bestätigt dargestellt werden, wenn eine geeignete aktuelle Quelle vorliegt.

## 6.4 Trip Management

- Reise-Dashboard
- Reiseübersicht
- Tages-Timeline
- Kartenansicht
- Aktivitäten hinzufügen, entfernen und verschieben
- Aktivität durch Alternative ersetzen
- Tag neu planen
- Budgetübersicht
- Favoriten übernehmen
- Reiseinformationen speichern
- Reiseänderungen versionieren

## 6.5 Travel Companion

Kontextbezogener Assistent für bereits geplante Reisen.

Beispiele:

- „Was können wir heute bei Regen machen?“
- „Welche Sehenswürdigkeiten liegen in der Nähe?“
- „Plane den Nachmittag entspannter.“
- „Welche Alternative gibt es zu diesem Programmpunkt?“

Änderungen am gespeicherten Reiseplan werden als Vorschlag dargestellt und nur nach ausdrücklicher Bestätigung übernommen.

## 6.6 Benutzerkonto und Datenschutzfunktionen

- Registrierung und E-Mail-Verifikation
- Login und sichere Sitzungen
- Profil und Spracheinstellungen
- gespeicherte Reisen und Favoriten
- Datenexport
- Kontolöschung
- Consent-Verwaltung
- nachvollziehbare Rechte- und Zugriffskontrolle

Repository-Stand: E-Mail-Verifikation, Passwort-Reset, Datenexport als JSON und Kontolöschung sind umgesetzt und getestet; Profil- und Spracheinstellungen, Favoriten und Consent-Verwaltung sind noch offen.

---

# 7. Geschäftsmodell und Erlösquellen

YourTrip verwendet ein hybrides Geschäftsmodell aus Abonnements und Affiliate-Provisionen.

## 7.1 B2C-Tarifmodell

Die aktuelle Produktannahme sieht drei Tarife mit monatlichen Planungskontingenten vor. Preise für Basic und Pro sind noch festzulegen. Die Abonnements-Abwicklung ist im Repository noch nicht umgesetzt; Mollie ist als Zahlungsanbieter vorgesehen (Abschnitt 7.3).

| Tarif | Preis (brutto, noch festzulegen) | Reiseplanungen pro Monat | Affiliate-Angebote |
|---|---:|---:|---|
| Free | 0 € | 3 | Ja, gekennzeichnet |
| Basic | Noch festzulegen | 10 | Nein |
| Pro | Noch festzulegen | 30 | Nein |

Die vollständige Reiseplanung wird separat von Smalltalk und Travel-Companion-Nachrichten kontingentiert. Kleine Änderungen an einer Aktivität sollen nicht automatisch eine komplette Planung verbrauchen. Die technische Definition einer abrechenbaren Planung muss vor dem Launch festgelegt werden.

## 7.2 Affiliate-Erlöse

Affiliate-Erlöse entstehen ausschließlich bei Nutzern des kostenlosen Tarifs, soweit das jeweilige Angebot und Partnerprogramm dies erlauben.

Mögliche Kategorien:

- Unterkünfte
- Aktivitäten und Erlebnisse
- Touren und Tickets
- Mietwagen
- Transfers und Mobilität
- Flüge
- weitere Reiseprodukte

Mögliche Partner beziehungsweise Netzwerke, deren Teilnahmebedingungen und tatsächliche Verfügbarkeit einzeln geprüft werden müssen:

- Travelpayouts
- Booking.com über verfügbare Affiliate-Programme beziehungsweise Netzwerke
- GetYourGuide
- Expedia
- Lufthansa beziehungsweise passende Flug-Affiliate-Angebote
- Auto Europe
- World Nomads
- AXA Schengen

### Affiliate-Automatisierung

Zielprozess:

1. YourTrip importiert oder recherchiert einen Place beziehungsweise ein Hotel.
2. Das System identifiziert den Anbieter und gegebenenfalls eine externe Produkt-ID.
3. Es prüft, welche aktivierten Partner passende Angebote liefern.
4. Der jeweilige Partneradapter erzeugt einen Deeplink oder übernimmt einen vom Partner gelieferten Tracking-Link.
5. Der Link wird dem richtigen Datensatz zugeordnet.
6. Klicks werden datensparsam erfasst.
7. Conversions und Provisionen werden importiert, sofern der Partner Reporting bereitstellt.

**Repository-Stand:** Schritte 1 bis 6 sind technisch umgesetzt (Partnerkatalog, Onboarding-Assistent, verschlüsselte Credentials, Travelpayouts-Adapter, deterministische Linkgenerierung, datensparsames Klicktracking, Link-Health-Check, Dublettenprüfung). Schritt 7 (Conversion-Import) wartet auf geklärten Report-API-Zugang (Betreiber-Aufgabe H-7). Die Live-Aktivierung des ersten Partners ist Betreiberaufgabe (H-1).

Es ist nicht garantiert, dass jeder Anbieter Links anhand eines Hotelnamens automatisch erzeugen lässt. Wo eine API, ein Feed, eine Produkt-ID oder eine manuelle Partnerfreigabe erforderlich ist, muss der jeweilige Adapter das abbilden.

## 7.3 Abonnement-Abwicklung

Mollie ist als Zahlungsanbieter vorgesehen.

Benötigte Funktionen:

- Checkout
- wiederkehrende Zahlungen
- Webhook-Verarbeitung
- Statusverwaltung für Abonnements
- Tarifrechte und Entitlements
- Upgrades und Downgrades
- Kündigung
- fehlgeschlagene Zahlungen und Wiederholungslogik
- Rechnungs- und Zahlungsübersicht
- sichere Zuordnung zum Benutzerkonto

Die Tarifrechte müssen serverseitig geprüft werden. Die reine Anzeige eines Tariflabels im Frontend darf keine Berechtigung erteilen.

## 7.4 Spätere Erlösoptionen

Nicht Bestandteil des Release-1-Basismodells:

- B2B-Destination- oder Partner-Dashboards
- White-Label-Reiseplanung
- API-Zugänge
- gesponserte Destination-Platzierungen
- zusätzliche Premium-Funktionen

Solche Angebote werden erst nach validiertem B2C-Produkt und nachgewiesener Nachfrage entwickelt.

---

# 8. Wettbewerb und Differenzierung

YourTrip bewegt sich in einem Markt mit etablierten Reise-, Buchungs-, Karten-, Bewertungs- und Reiseplanungsplattformen. Eine vollständige aktuelle Wettbewerbs- und Preisrecherche ist nicht Bestandteil dieser Fassung und muss vor einer Investorenansprache ergänzt werden.

## 8.1 Wettbewerbsgruppen

| Wettbewerbsgruppe | Typischer Schwerpunkt | Ansatzpunkt für YourTrip |
|---|---|---|
| Buchungsplattformen | Unterkunft, Flug und Buchung | Anbieterübergreifende Planung vor der Buchung |
| Bewertungs- und Inspirationsplattformen | Bewertungen, Empfehlungen und Inhalte | Übergang von Inspiration in einen editierbaren Reiseplan |
| Karten- und Navigationsdienste | Orte, Routen und Navigation | Kombination mit Interessen, Tagesstruktur und Budget |
| Klassische Reiseplaner | Routen und Reiseorganisation | KI-gestützte Anpassung und dynamische Datenanreicherung |
| Generische KI-Assistenten | Dialog und Textgenerierung | Strukturierte Daten, Validierung und persistente Reiseorganisation |

## 8.2 Differenzierungsmerkmale

1. **Vom Wunsch zum nutzbaren Reiseplan:** nicht nur Chat-Antwort, sondern editierbare Reise.
2. **Datenbasierte KI:** strukturierte Destination- und Place-Daten statt ausschließlich generierter Fakten.
3. **Geografische Plausibilität:** Distanzen, Reisezeiten und Tagesabläufe werden geprüft.
4. **Dynamische Aktualisierung:** touristische Daten werden bedarfsgerecht nachgeladen.
5. **Affiliate-neutraler Premium-Tarif:** zahlende Nutzer erhalten ein affiliatefreies Nutzungserlebnis.
6. **Progressive Registrierung:** erster Reiseentwurf ohne Konto möglich.
7. **Nutzerkontrolle:** Änderungen werden vorgeschlagen und bestätigt.

---

# 9. Marketing- und Vertriebsstrategie

## 9.1 Markteinführung

Der Start soll nicht mit einer europaweiten bezahlten Marketingkampagne erfolgen. Zunächst werden Produktqualität und Nutzerbindung in einem überschaubaren Markt validiert.

### Phase A: Vorbereitungsmarketing

- Landingpage mit klarer Positionierung
- Warteliste beziehungsweise Beta-Anmeldung
- Social-Media-Auftritt
- Aufbau redaktioneller Destination-Inhalte
- Suchmaschinen-Grundlagen
- gezielte Ansprache von Reiseinteressierten und Testnutzern

### Phase B: Closed Beta

- kleine Gruppe realer Nutzer
- unterschiedliche Reisearten testen
- strukturierte Feedback-Abfragen
- Messung der Wizard-Abschlussrate
- Prüfung der Qualität generierter Reisepläne
- Fehler und Abbrüche analysieren
- Kosten je erfolgreicher Planung messen

### Phase C: Öffentlicher Launch

- Veröffentlichung in Deutschland
- SEO-optimierte Destination-Seiten
- Content-Marketing
- Kooperationen mit Reisebloggern und passenden Creators
- gezielte Social-Media-Kampagnen
- Referral-Mechanismen erst nach stabiler Produktqualität

### Phase D: Skalierung

- weitere europäische Sprachen
- neue Destination-Themen
- Affiliate-Partner ausbauen
- bezahlte Kampagnen nach CAC-Messung
- Conversion-Optimierung
- Retention und Wiederkehr fördern

## 9.2 Marketingkanäle

| Kanal | Zweck | Kennzahl |
|---|---|---|
| SEO | Organische Destination- und Themenzugriffe | organische Nutzer, Rankings, Planungsstarts |
| Content-Marketing | Vertrauen und Inspiration | Engagement, Newsletter-Anmeldungen |
| Social Media | Bekanntheit und Community | Reichweite, Klicks, Registrierungen |
| Creator-Kooperationen | Glaubwürdige Produkterfahrung | qualifizierte Besuche, Aktivierung |
| E-Mail | Nutzerbindung und Reaktivierung | Öffnungsrate, Wiederkehr |
| Paid Search/Social | Skalierbare Neukundengewinnung | CAC, Conversion, Payback |
| Empfehlungsprogramm | Organisches Wachstum | Einladungen und aktivierte Nutzer |

## 9.3 Content-Strategie

Inhalte sollen nicht nur für Suchmaschinen produziert werden. Sie sollen echte Reiseentscheidungen unterstützen.

Mögliche Formate:

- Wochenendtrips in Europa
- Rundreisen und Roadtrips
- Reiseziele nach Saison
- Familienfreundliche Destinationen
- Städtereisen mit Tagesplänen
- Natur- und Aktivurlaube
- Regenalternativen und Indoor-Aktivitäten
- Destination-Vergleiche
- Reisebudgets und Aufenthaltsdauer

Automatisch generierte Texte dürfen nicht ungeprüft massenhaft veröffentlicht werden. Jede veröffentlichte Destination-Seite braucht nachvollziehbare Daten, Informationswert und Qualitätskontrolle.

---

# 10. Technische Architektur und Betrieb

## 10.1 Architekturprinzip

Für die erste Produktphase wird ein modularer Symfony-Monolith eingesetzt. Microservices sind nicht erforderlich, solange kein konkreter Skalierungs- oder Organisationsbedarf besteht.

## 10.2 Stack: Ist-Stand im Repository und Ziel

| Bereich | Ist-Stand (Repository, verifiziert) | Ziel |
|---|---|---|
| Backend | Symfony 7.4 LTS | unverändert |
| Sprache | PHP 8.4 | unverändert |
| Frontend | Twig; manuelles CSS im Farbkonzept des Plans | Tailwind-Build und Stimulus-Controller (bewusst zurückgestellt, P2) |
| Datenbank | PostgreSQL 16 (Docker, Migrationen über Doctrine) | unverändert |
| ORM | Doctrine ORM 3 | unverändert |
| Geodaten | Float-Koordinatenspalten | PostGIS für räumliche Abfragen |
| KI | Symfony AI Bundle mit OpenAI-Plattform-Bridge; Modelle über `AI_PLANNER_MODEL`/`AI_COMPANION_MODEL` (derzeit `gpt-4o-mini` als Beispielkonfiguration) | Mistral-Plattform mit Mistral Small und Mistral Medium (Abschnitt 10.7) |
| Hintergrundjobs | Symfony Messenger, Doctrine-Transport, dauerhafter Worker in Compose inklusive `failed`-Transport | Retry-Strategie, Idempotenz-Tests, Queue-Überwachung |
| Cache | Cache-basiertes Rate Limiting; Redis ist nicht Bestandteil des Stacks | Redis nur bei nachgewiesenem Bedarf |
| Karten | nicht integriert | MapLibre GL JS |
| Zahlungsanbieter | nicht integriert | Mollie |
| Monitoring | Health-Endpunkte `/health`, `/health/ready`; kein Fehlertracking | GlitchTip |
| Tests | PHPUnit (lokal SQLite in-memory, CI zusätzlich PostgreSQL), Playwright-E2E in CI | E2E-Ausbau: JS-Fehler, Mobile-Viewports, Companion |
| Qualität | PHPStan Level 9, Composer Audit, Code Style, Deployment-Check | Dependency-Update-Strategie dokumentieren |
| Deployment | Docker (Apache, `FallbackResource`), Docker Compose (App, Datenbank, Worker), GitHub Actions | CI/CD mit Image-Prüfung, Smoke Tests, kontrollierten Migrationen |

Versions- und Paketkompatibilität muss vor jedem Release anhand offizieller Dokumentation und Security Advisories geprüft werden. Die in der bestehenden Lockdatei fixierten Versionen sind maßgeblich für reproduzierbare Builds. Die Symfony-AI-Pakete stehen aktuell als Beta-Version in der Lockdatei; die Upgrade-Strategie ist zu dokumentieren (AP-3).

## 10.3 Fachliche Module

- Identity
- Destination
- Place
- Discovery
- Planning
- AI
- Trip
- Affiliate
- Billing
- Media
- Analytics
- Administration
- Compliance

## 10.4 Destination- und Datenpipeline

Die Datenpipeline soll asynchron arbeiten:

1. Quelle konfigurieren und Lizenz dokumentieren.
2. Geografische Stammdaten importieren.
3. externe IDs und Beziehungen normalisieren.
4. Duplikate erkennen.
5. Datensätze speichern.
6. POIs für relevante Regionen nachladen.
7. Datenqualität und Aktualität bewerten.
8. bei Reiseplanung fehlende Daten gezielt ergänzen.
9. Affiliate-Angebote separat abgleichen.
10. Fehler, Kosten und Aktualisierungen protokollieren.

Die Reiseplanung darf nicht davon abhängen, dass ein vollständiger Europa-Import während einer Nutzeranfrage stattfindet.

## 10.5 KI-Kostenkontrolle

- Tokenverbrauch pro Planung messen. Im Repository umgesetzt: `AiGenerationUsage` je Generierung mit Zweck, Provider, Modell, Promptversion, Token-Usage aus Agent-Metadaten, Laufzeit, Ergebnisstatus und Fallback-Nutzung.
- Modell je Aufgabe passend auswählen (Modellrouting, Abschnitt 10.7).
- Kontext begrenzen.
- Wiederverwendbare Daten cachen.
- Nutzerkontingente serverseitig erzwingen. Noch offen: maximale Token, Wiederholungen und Kosten pro Nutzer und Zeitraum begrenzen (AP-3).
- Rate Limits setzen. Umgesetzt: Plan-Wizard, Companion, Affiliate-Redirect, Login, Registrierung.
- Abbruch und Wiederaufnahme unterstützen.
- Kosten je erfolgreichem Reiseentwurf ausweisen; Basis dafür ist die je Generierung persistierte Nutzungserfassung.

## 10.6 Betrieb und Sicherheit

- Produktionsworker für Messenger
- sichere Secrets-Verwaltung
- PostgreSQL-Backups und Restore-Tests
- Monitoring und Fehlertracking
- Queue-Monitoring
- Health-Checks
- Rate Limiting
- CSRF und sichere Sessions
- Schutz gegen offene Redirects und SSRF
- Zugriffsschutz auf Reisen und Kontodaten
- dokumentierte Deployment- und Recovery-Prozesse

## 10.7 KI-Modellstrategie: Mistral Small und Mistral Medium

**Produktentscheidung:** YourTrip nutzt die Modelle Mistral Small und Mistral Medium der Mistral-Plattform. Die aktuelle Repository-Version setzt die OpenAI-Plattform-Bridge von Symfony AI ein; der Wechsel zur Mistral-Plattform ist ein definierter Umstellungsschritt vor dem Livegang.

**Modellverwendung**

| Aufgabe | Modell | Begründung |
|---|---|---|
| Travel Companion, einfache Dialoge, kostensensible Aufgaben | Mistral Small | niedrigste variable Kosten je Nachricht, ausreichende Qualität für Fragen zum gespeicherten Plan |
| Vollständige Reiseplanungen (`trip_planner`) und komplexe Aufgaben | Mistral Medium | höhere Planungsqualität, striktes JSON-Schema, strukturierte Tagesentwürfe |

**Technische Umsetzung**

- Symfony AI unterstützt Mistral als Plattform (offizielles Paket `symfony/ai-mistral-platform`); die Plattform wird in `config/packages/ai.yaml` ausgetauscht.
- Die Modellzuordnung erfolgt über die bestehenden Umgebungsvariablen `AI_PLANNER_MODEL` (Mistral Medium) und `AI_COMPANION_MODEL` (Mistral Small); die Ports und Adapter in `src/AI` bleiben unverändert.
- Secrets-Umstellung: `MISTRAL_API_KEY` ersetzt `OPENAI_API_KEY` in `.env.example`, `compose.yaml`, Deployment-Check und Betreiber-Dokumentation (H-4).
- Der deterministische Fallback bleibt unverändert: Ohne Key oder bei Provider-Ausfall erzeugt `DeterministicTripDraftGenerator` einen nutzbaren Reiseentwurf.
- Vor dem produktiven Wechsel sind die Symfony-AI-Beta-Abhängigkeiten zu bewerten, die Planqualität je Modell anhand der hinterlegten Evaluierungsfälle (Familienreise, Rundreise, knappe Budgets) zu vergleichen und die tatsächlichen Token-Kosten aus `AiGenerationUsage` auszuwerten.

**Preisbasis (Stand November 2026, je 1 Million Tokens)**

| Modell | Eingabe | Ausgabe |
|---|---:|---:|
| Mistral Small 4 | ca. 0,15 USD | ca. 0,60 USD |
| Mistral Medium 3.5 | ca. 1,50 USD | ca. 7,50 USD |

Beispielrechnung je vollständiger Reiseplanung mit rund 8.000 Eingabe- und 4.000 Ausgabe-Tokens: Mistral Small rund 0,005 USD, Mistral Medium rund 0,04 USD je Planung. Die im Finanzplan verwendete Budgetannahme von 0,02–0,05 € je vollständiger Reiseplanung deckt damit Medium-basierte Planungen ab; Companion-Nachrichten auf Basis von Mistral Small liegen deutlich darunter. Die Werte sind mit realen Prompts, Tokenmengen und Tool-Aufrufen zu verifizieren; die Nutzungserfassung je Generierung ist im Repository implementiert.

---

# 11. Recht, Datenschutz und Compliance

YourTrip richtet sich an europäische Verbraucher. Vor dem öffentlichen Start sind mindestens folgende Themen fachkundig zu prüfen:

- Impressum und Betreiberangaben
- Datenschutzerklärung und Verzeichnis der Datenverarbeitungen
- Auftragsverarbeitungsverträge mit Dienstleistern, soweit erforderlich
- Rechtsgrundlagen für Datenverarbeitung
- Consent- und Cookie-Konzept
- Affiliate-Kennzeichnung und Werbetransparenz
- Nutzungsbedingungen
- Datenexport und Kontolöschung
- Datenübermittlung an KI-, Karten- und Datenanbieter
- Nutzungsrechte für Geodaten, POIs und Bilder
- Verbraucherinformationen für Abonnements
- Kündigungsprozess und Zahlungsinformationen
- Umsatzsteuer und grenzüberschreitende digitale Leistungen
- steuerliche Behandlung von Affiliate-Provisionen

YourTrip tritt in Phase 1 nicht als Reiseveranstalter auf und nimmt keine Reisebuchungen im eigenen Namen entgegen. Die konkrete rechtliche Einordnung und Abgrenzung muss dennoch vor dem Launch fachkundig geprüft werden.

Bei OpenStreetMap sind insbesondere ODbL, Attribution und mögliche Share-Alike-Pflichten zu berücksichtigen. Bei GeoNames, Wikidata, kommerziellen APIs und Bildquellen gelten jeweils eigene Bedingungen.

---

# 12. Organisation und Personalplanung

## 12.1 Startorganisation

Das Basismodell ist ein schlankes, gründergeführtes Digitalprodukt.

Kernaufgaben:

- Produktstrategie und Priorisierung
- Backend- und Frontend-Entwicklung
- KI-Integration und Evaluierung
- Datenquellen und Partnerintegrationen
- UX und Qualitätssicherung
- Marketing und Content
- Support und Betrieb
- Finanzen und Administration

## 12.2 Externe Unterstützung

Sinnvoller externer Einsatz:

- Rechtsberatung und Datenschutzprüfung
- Steuerberatung und Buchhaltung
- punktuelle UX-/Design-Unterstützung
- Penetrationstest oder Security Review
- gegebenenfalls Content- und Übersetzungsunterstützung

Eine Festanstellung ist im Basisplan zunächst nicht vorgesehen. Externe Kosten sollen nur bei nachgewiesenem Bedarf entstehen.

## 12.3 Gründerarbeitszeit

Die Finanzplanung weist keine marktübliche Gründervergütung aus. Die eigene Entwicklungs-, Produkt- und Marketingarbeit ist damit wirtschaftlich nicht kostenlos, wird aber im Cash-Kostenmodell nicht als Auszahlung angesetzt.

Für eine realistische Vollkostenbetrachtung muss später eine kalkulatorische Gründervergütung ergänzt werden.

---

# 13. Phasen- und Umsetzungsplan

Die Roadmap baut auf dem vorhandenen Repository auf. Sie ist keine Neuimplementierung von null.

## Phase 0 – Bestandsaufnahme und Release-Gates

**Ziel:** Tatsächlichen Ist-Stand verifizieren und Release-Blocker schließen.

Im Repository bereits umgesetzt:
- CI vollständig mit Composer Audit, PHPStan Level 9, PHPUnit (inklusive PostgreSQL-Job) und Playwright-E2E.
- Migrationen gegen leere PostgreSQL-Datenbank in CI; Messenger-Worker und Doctrine-Transport in Compose inklusive `failed`-Transport.
- Docker-Produktionsstart mit Health-Checks und `app:deployment:check` (Pflicht-Secrets, kontrollierter Abbruch).
- Backup-/Restore-Skripte; Startverhalten bei DB-Ausfall (kein Crash-Loop, Worker warten).
- Rate Limiting für Login und Registrierung; Konto-Funktionen (Verifikation, Reset, Export, Löschung).

Offen:
- Bestandsmigration gegen ein vorheriges Release-Schema testen und Rollback-Strategie dokumentieren (AP-2).
- Messenger-Restpunkte: Retry-Strategie, Idempotenz-/Doppelzustellungstests, Queue-Überwachung (AP-11).
- Monitoring GlitchTip mit Alarmierung aufschalten (AP-11; Betreiber H-5).
- Restore-Echtest in getrennter Umgebung (Betreiber H-5).

**Ergebnis:** Reproduzierbar startfähige Staging-Umgebung.

**Gate:** Kein Beta-Start ohne reproduzierbaren Deployment- und Restore-Test.

## Phase 1 – B2C-MVP vervollständigen

**Ziel:** Vollständige Nutzerreise von der Inspiration bis zur gespeicherten Reise.

Im Repository bereits umgesetzt:
- Wizard (5 Schritte, serverseitig validiert) und anonyme Planung mit Session und Status-Endpunkt.
- Registrierung mit Übernahme des anonymen Reiseentwurfs nach Bestätigung (`/plan/{token}/save`).
- Basis-Dashboard, Tagesplanung bearbeiten (Aktivitäten hinzufügen/entfernen), TripVoter.
- Companion mit Rate Limit und Eingabelimits.
- E2E-Tests für Registrierung/Login, Planen/Speichern und Affiliate-Redirect.

Offen:
- Kartenansicht (MapLibre) und Favoriten.
- Tailwind-Build statt manuellem CSS, Stimulus-Controller (P2).
- Mobile Viewports und JavaScript-Fehler im E2E-Ausbau behandeln.
- Fehler- und Ladezustände finalisieren.

**Ergebnis:** Nutzbarer Reiseplaner ohne vollständige Monetarisierung.

## Phase 2 – Automatischer Destination-Aufbau

**Ziel:** Europaweite geografische Basis ohne manuelle Komplett-CSV.

Im Repository bereits umgesetzt:
- GeoNames-Basisimport für Europa (CC BY 4.0): idempotente Upserts, Messenger-Batches je Land, `app:geo:import`, `DataSource`-Herkunft.
- OSM/Overpass-Anreicherung (ODbL) mit Frische-Fenster: `app:destination:enrich` für POIs, Unterkünfte und Aktivitäten.
- Freitext-Destinationssuche: `DestinationResolver` legt unbekannte Ziele on demand an.
- Destination-Manager im Admin-Bereich: Suche, Import-/Anreicherungsläufe, Retry, Duplikate-Merge, CSV-Import/-Export als optionales Werkzeug.

Offen:
- PostGIS-Migration der Koordinatenspalten und räumliche Abfragen.
- Reproduzierbare Fixtures für Entwicklung und Tests (AP-10).
- Luftlinien-Entfernung ausdrücklich als Schätzung kennzeichnen, fehlende Geodaten als Warnung (AP-4).
- Datenqualitätsmetriken und regelmäßige Aktualisierungsläufe überwachen; Wikidata als optionale Quelle bewerten.

**Ergebnis:** Europaweite geografische Basis mit dynamischer touristischer Anreicherung. Das Phase-Gate ist im Kern bereits erfüllt: Eine neue Destination kann ohne manuelle Datenanlage gefunden und geplant werden.

**Gate:** Eine neue Destination muss ohne manuelle Datenanlage gefunden und für die Planung verwendet werden können.

## Phase 3 – Affiliate-System produktionsfähig machen

**Ziel:** Nach Partnerzulassung und Zugangsdaten automatische Angebotszuordnung und Linkgenerierung ermöglichen.

Im Repository bereits umgesetzt:
- Partnerkatalog mit Status-Lifecycle, Onboarding-Assistent, verschlüsselten Credentials (AES-256-GCM, Fail-closed), Verbindungstest, Testlink, Aktivierung nur nach Betreiberbestätigung, Audit-Log.
- Travelpayouts-Adapter gegen die offizielle Links-API (HTTP-Mock-Tests).
- Automatische und manuelle Linkgenerierung (deterministisch, idempotent), Redirect-Sicherheit (HTTPS, Host-Allowlist, CRLF-Schutz, GET-only), Klicktracking ohne IP/Referrer.
- Dublettenprüfung, Saison-Feld, Link-Health-Check, Admin-Bereich, Werbekennzeichnung, `AccommodationOfferMatcher`.

Offen (Entwicklung):
- Angebotsimport aus offiziell freigegebenen Feeds (AP-8).
- Conversion-Import mit idempotenter externer Transaktions-ID und Statusabbildung (AP-8, nach H-7).
- Weitere Adapter (Booking.com/CJ, GetYourGuide, Expedia Creator) erst nach manueller Verifikation der Linkwerkzeuge (H-2).

Offen (Betreiber):
- Travelpayouts-Onboarding inklusive Registrierung, Token, Verbindungstest und Live-Aktivierung (H-1).
- Folgepartner-Anmeldungen, Feed-Freigaben, Conversion-Report-Zugang (H-2, H-7).

**Ergebnis:** Betriebliches Affiliate-System mit dokumentierten Partnerprozessen; der erste Partner wird erst mit Status `active` beworben.

**Gate:** Mindestens ein real zugelassener Partner ist end-to-end getestet. Testlinks allein gelten nicht als Umsatznachweis.

## Phase 4 – Billing und Premium-Tarife

**Ziel:** Bezahlte Abonnements einführen. Die Abwicklung ist im Repository noch nicht umgesetzt.

Aufgaben:
- Free-/Plus-/Pro-Entitlements definieren.
- Mollie Checkout und Subscription-API integrieren.
- Webhooks idempotent verarbeiten.
- Upgrade, Downgrade und Kündigung umsetzen.
- fehlgeschlagene Zahlungen behandeln.
- Rechnungs- und Zahlungsstatus anzeigen.
- KI-Limits und Kostenkontrolle aktivieren.
- Affiliate-Freiheit bezahlter Tarife serverseitig absichern.

**Ergebnis:** Monetarisierungsfähiges B2C-Produkt.

## Phase 5 – Closed Beta

**Ziel:** Produktqualität und Zahlungsbereitschaft mit echten Nutzern validieren.

Aufgaben:
- Beta-Nutzer rekrutieren.
- reale Reisen testen.
- Feedback strukturiert sammeln.
- Reisequalität bewerten.
- Kosten je Reise messen.
- Aktivierung und Retention messen.
- Affiliate-Klicks und Partnerkonversion beobachten.
- Preise und Kontingente testen.

**Ergebnis:** Nachweis, welche Funktionen und Tarife echten Kundennutzen erzeugen.

## Phase 6 – Öffentlicher Launch

**Ziel:** Kontrollierter Marktstart.

Aufgaben:
- rechtliche Abnahme
- Support- und Kontaktprozesse
- Monitoring und Alarmierung
- SEO-Basis und Destination-Content
- Launch-Kampagne
- Content-Marketing
- erste Partnerkooperationen
- wöchentliche Produkt- und Finanzanalyse

**Ergebnis:** Öffentlich verfügbares B2C-Produkt.

## Phase 7 – Wachstum und Internationalisierung

**Ziel:** Nutzerbasis und wiederkehrende Umsätze ausbauen.

Aufgaben:
- weitere Sprachen
- neue Affiliate-Partner
- bessere Datenabdeckung
- Conversion-Optimierung
- Referral- und E-Mail-Mechanismen
- Performance und KI-Kosten optimieren
- weitere Reisearten und Funktionen nach Nutzungsdaten priorisieren

## Phase 8 – Optionale B2B-Erweiterung

**Ziel:** Erst nach belastbarem B2C-Nachweis mögliche B2B-Chancen bewerten.

Die spätere B2B-Strategie kann im Gesamtkontext von VisionGastro.de/GastroOS-MCP betrachtet werden. Sie ist ein separates Vorhaben und wird nicht in die B2C-Basisumsatzplanung eingerechnet.

Mögliche Prüfbereiche:
- wiederverwendbare Daten- und Tool-Schnittstellen
- Partner- oder Destination-Dashboards
- API-Angebote
- B2B-Integrationen

**Entscheidungstor:** B2B erst starten, wenn B2C-Nutzung, Betrieb und Unit Economics belastbar sind und ein konkreter zahlender B2B-Kunde beziehungsweise validierter Bedarf vorliegt.

---

# 14. Zeitplanung

Der Consumer-Kern (Wizard, KI-Generierung mit Fallback, Reisen speichern und bearbeiten, Companion, Destination-Import, Affiliate-System, Konto-Funktionen, E2E-Tests) ist nach Repository-Stand weitgehend umgesetzt. Die ursprüngliche Orientierung von etwa 16–22 Wochen fokussierter Teilzeitentwicklung für den Consumer-Kern ist daher nicht als verbleibende Restlaufzeit zu verstehen. Verbleibend sind die Release-Finalisierung (Messenger-Restpunkte, Monitoring, Bestandsmigration, KI-Kostenlimits), der Frontend-Ausbau (Kartenansicht, Favoriten, Tailwind/Stimulus), der KI-Wechsel auf Mistral Small/Medium (Abschnitt 10.7), die Mollie-Abwicklung, die Betreiber-Aufgaben (Partner-Onboarding, Rechtstexte, Hosting, Mailer, Restore-Test) sowie die Closed Beta.

| Zeitraum ab Projektfreigabe | Schwerpunkt | Ergebnis |
|---|---|---|
| Monat 1 | Messenger-Restpunkte, Monitoring (GlitchTip), Bestandsmigration, KI-Kostenlimits, Mistral-Wechsel | Stabil überwachter Betrieb, KI auf Mistral Small/Medium |
| Monat 2 | Frontend-Ausbau (Kartenansicht, Favoriten, Mobile UX), parallel Betreiber-Aufgaben (Partner-Onboarding H-1, Rechtstexte H-3, Mailer H-4) | Vollständige Nutzerreise, Partner-Zulassung läuft |
| Monat 3 | Mollie-Billing, Tarifrechte, erster realer Affiliate-Partner live | Zahlungsfähiger Release-Kandidat |
| Monat 4 | Closed Beta, Kosten- und Nutzungsmessung auf Basis `AiGenerationUsage`, Preis- und Kontingenttests | Validierte Nutzerabläufe und Kosten |
| Monat 5 | Qualitätsverbesserung, SEO-Basis, Destination-Content, Launch-Vorbereitung | Release-Reife nach Checkliste |
| Monat 6 | Öffentlicher Start | B2C-Release |

Die Dauer hängt von API-Freigaben, Partnerzulassungen, Datenlizenzen, tatsächlicher Restarbeit und verfügbarer Gründerzeit ab. Partnerfreigaben können außerhalb des Einflussbereichs des Entwicklungsteams liegen.

---

# 15. Finanzplan – Grundlagen und Annahmen

## 15.1 Finanzmodell: Was ist verbindlich und was ist Annahme?

**Aktuelle Kostenannahmen des Gründers:**

- VPS/Hosting: 5–25 € monatlich, abhängig von Auslastung und Skalierung.
- Buchhaltung: 360 € jährlich, da sie selbst erledigt wird.
- Rechtstexte: 30 € monatlich.
- Versicherung: 30 € monatlich.
- Sonstige Kosten: 20 € monatlich.
- Mistral API: vorläufig 0,02–0,05 € je vollständiger Reiseplanung als Budgetannahme, gestützt auf die aktuellen Preise von Mistral Medium 3.5 (Abschnitt 10.7); Companion-Nachrichten auf Basis von Mistral Small liegen mit rund 0,005 € je Anfrage deutlich darunter.

Damit ergeben sich fixe Grundkosten von **115–135 € monatlich beziehungsweise 1.380–1.620 € jährlich**. KI-, Zahlungs- und weitere API-Kosten kommen nutzungsabhängig hinzu.

**Tarifkontingente als aktuelle Produktannahme:**
- Free: 3 Reiseplanungen pro Monat.
- Basic: 10 Reiseplanungen pro Monat.
- Pro: 30 Reiseplanungen pro Monat.

Noch offen sind endgültige Tarifpreise, Smalltalk-/Companion-Kontingente, tatsächliche Modellkosten, Affiliate-Provisionen, Zahlungsgebühren, externe Daten- und Routingkosten sowie eine mögliche Gründervergütung.

Die Kalkulation ist ein Bootstrap-Planungsmodell. Die Annahmen müssen nach einer Beta mit echten Nutzungsdaten aktualisiert werden.

## 15.2 Preis- und Umsatzannahmen

Die Preise für Basic und Pro sind noch nicht festgelegt. Frühere Preisüberlegungen von 7,99 € und 14,99 € können als Hypothese getestet werden, sind aber keine verbindliche Entscheidung.

Für eine vorläufige Vergleichsrechnung kann ein durchschnittlicher Netto-Aboerlös von 8,20 € je zahlendem Nutzer und Monat eingesetzt werden. Dieser Wert muss nach Festlegung der Preise, Tarifverteilung und Umsatzsteuerbehandlung ersetzt werden.

### Direkte KI-Planungskosten bei vollständiger Kontingentausschöpfung

Bei angenommenen 0,02–0,05 € je vollständiger Reiseplanung ergeben sich:

| Tarif | Planungen/Monat | KI-Kosten/Monat |
|---|---:|---:|
| Free | 3 | 0,06–0,15 € |
| Basic | 10 | 0,20–0,50 € |
| Pro | 30 | 0,60–1,50 € |

Diese Werte umfassen ausschließlich die angenommene vollständige Reiseplanung. Smalltalk, Travel Companion, zusätzliche Recherche, Geocoding, Routing und sonstige API-Aufrufe müssen separat gemessen und budgetiert werden.

### Modellstrategie

Entscheidung (Abschnitt 10.7): YourTrip setzt Mistral Small und Mistral Medium ein.

- Mistral Small als Standardmodell für Travel Companion, einfache Dialoge und kostensensible Aufgaben.
- Mistral Medium für vollständige Reiseplanungen und Aufgaben mit höherem Qualitätsbedarf.
- Modellrouting über `AI_PLANNER_MODEL` (Medium) und `AI_COMPANION_MODEL` (Small); Plattformwechsel von der aktuellen OpenAI-Bridge zur Mistral-Plattform (`symfony/ai-mistral-platform`) vor dem Livegang.
- Tokenverbrauch und Kosten je Nutzer, Aufgabe und Reise protokollieren; die nutzungsbasierte Erfassung je Generierung (`AiGenerationUsage`) ist im Repository implementiert.
- Limits und Fallbacks einrichten, damit keine unkontrollierten Kosten entstehen; die verbindlichen Kostenlimits je Nutzer und Zeitraum sind noch umzusetzen (AP-3).

Die Spanne von 2–5 Cent ist eine Budgetannahme für Medium-basierte Planungen und muss mit realen Prompts, Tokenmengen und Tool-Aufrufen verifiziert werden.

## 15.3 Affiliate-Umsatzannahme

Affiliate-Umsatz wird nicht als fester Betrag pro registriertem Nutzer angenommen, sondern als durchschnittlicher monatlicher Affiliate-Erlös pro aktivem Nutzer im Free-Angebot.

Planungsannahmen:
- Jahr 1: 0,18 € je durchschnittlichem monatlich aktivem Nutzer
- Jahr 2: 0,22 €
- Jahr 3: 0,25 €

Diese Werte sind Modellannahmen und müssen durch echte Partnerdaten validiert werden. Sie berücksichtigen nicht, dass einzelne Partner keine Freigabe erteilen, Angebote nicht verfügbar sind oder Buchungen storniert werden.

Paid-Nutzer werden im Modell nicht mit Affiliate-Umsatz angesetzt, da Paid-Tarife affiliatefrei bleiben sollen.

## 15.4 Nutzer- und Umsatzannahmen – Basisszenario

| Kennzahl | Jahr 1 | Jahr 2 | Jahr 3 |
|---|---:|---:|---:|
| Durchschnittlich monatlich aktive Nutzer (MAU) | 600 | 5.000 | 20.000 |
| Durchschnittlich zahlende Nutzer | 25 | 200 | 1.000 |
| Paid-Anteil an MAU | 4,2 % | 4,0 % | 5,0 % |
| Netto-Aboerlös je Paid-Nutzer/Monat | 8,20 € | 8,20 € | 8,20 € |
| Affiliate-Erlös je MAU/Monat | 0,18 € | 0,22 € | 0,25 € |

Die MAU-Zahlen sind Durchschnittswerte des jeweiligen Jahres, nicht Jahresendwerte. Sie setzen eine zunehmende Nutzergewinnung voraus.

## 15.5 Umsatzplanung – vorläufiges Vergleichsszenario

Da die Preise für Basic und Pro noch nicht final festgelegt sind, ist die Abo-Umsatzplanung eine Sensitivitätsrechnung und kein verbindlicher Forecast. Für den Vergleich wird vorläufig weiterhin ein Netto-Aboerlös von 8,20 € je Paid-Nutzer und Monat angenommen.

| Umsatzart (netto, Modell) | Jahr 1 | Jahr 2 | Jahr 3 |
|---|---:|---:|---:|
| Abonnements | 2.460 € | 19.680 € | 98.400 € |
| Affiliate-Provisionen (Annahme) | 1.296 € | 13.200 € | 60.000 € |
| **Gesamtumsatz** | **3.756 €** | **32.880 €** | **158.400 €** |

Diese Umsatzwerte bleiben als Vergleichsszenario erhalten. Sie sind nicht automatisch durch das neue Tarifmodell bestätigt. Vor einer belastbaren Finanzentscheidung müssen Preise, Tarifverteilung und tatsächliche Affiliate-Erlöse feststehen.

## 15.6 Kostenplanung – schlankes Bootstrap-Modell

Die Kosten werden in fixe Grundkosten und variable nutzungsabhängige Kosten getrennt. Der Gründer übernimmt Entwicklung, Buchhaltung und wesentliche Betriebsaufgaben selbst.

### Fixe laufende Grundkosten

| Kostenposition | Monatlich | Jährlich |
|---|---:|---:|
| VPS/Hosting | 5–25 € | 60–300 € |
| Buchhaltung (selbst erledigt) | 30 € | 360 € |
| Rechtstexte | 30 € | 360 € |
| Versicherung | 30 € | 360 € |
| Sonstige Kosten | 20 € | 240 € |
| **Gesamt** | **115–135 €** | **1.380–1.620 €** |

### Variable Kosten

| Kostenposition | Ansatz |
|---|---|
| Mistral-Reiseplanung | 0,02–0,05 € je Planung (Mistral Medium, Abschnitt 10.7), vorläufige Annahme |
| Mistral Companion/Smalltalk | rund 0,005 € je Nachricht (Mistral Small), separat messen und limitieren |
| Geocoding / Routing / Karten | abhängig von Anbieter und Nutzung |
| Daten- und Partner-APIs | abhängig von Quelle, Vertrag und Abrufvolumen |
| Zahlungsgebühren | abhängig von Zahlungsanbieter und Transaktionen |

### Beispielhafte KI-Kosten bei voller Nutzung

| Nutzung | Planungen/Monat | KI-Kosten/Monat |
|---|---:|---:|
| 1 Free-Nutzer | 3 | 0,06–0,15 € |
| 1 Basic-Nutzer | 10 | 0,20–0,50 € |
| 1 Pro-Nutzer | 30 | 0,60–1,50 € |
| 100 Pro-Nutzer | 3.000 | 60–150 € |
| 1.000 Pro-Nutzer | 30.000 | 600–1.500 € |

Die Werte berücksichtigen keine Companion-Nachrichten, externen Datenabrufe oder sonstigen variablen Kosten. Kontingent und tatsächlicher Verbrauch müssen getrennt gemessen werden.

Für den Start wird mit 115–135 € monatlichen Fixkosten zuzüglich tatsächlicher variabler Nutzungskosten geplant. Einmalige Gründungs-, Beratungs-, Rechtsprüfungs- oder Designkosten sind separat zu budgetieren.

## 15.7 Ergebnisplanung – schlankes Basismodell

Die vorherige pauschale Kostenplanung wird durch das Bootstrap-Modell ersetzt. Bei konservativ angesetzten 135 € monatlichen Fixkosten ergeben sich 1.620 € jährlich.

| Kennzahl | Jahr 1 | Jahr 2 | Jahr 3 |
|---|---:|---:|---:|
| Umsatz aus bisherigem Vergleichsszenario | 3.756 € | 32.880 € | 158.400 € |
| Fixe Grundkosten (Obergrenze) | 1.620 € | 1.620 € | 1.620 € |
| **Ergebnis vor variablen Kosten, Einmalkosten, Gründerlohn und Steuern** | **2.136 €** | **31.260 €** | **156.780 €** |

**Achtung:** Dies ist noch kein vollständiges Betriebsergebnis. Variable KI-, Zahlungs-, Karten-, Routing- und sonstige API-Kosten, Marketing, Einmalkosten, Steuern und Gründervergütung sind nicht enthalten. Die tatsächlichen Planungskosten werden anhand der Zahl real erzeugter Reiseplanungen berechnet.

## 15.8 Szenarienvergleich

Die folgende Tabelle zeigt drei mögliche Entwicklungen. Die Szenarien sind Modellrechnungen, keine Prognosen.

| Szenario | MAU Ø Jahr 1 | MAU Ø Jahr 2 | MAU Ø Jahr 3 | Umsatz Jahr 1 | Umsatz Jahr 2 | Umsatz Jahr 3 |
|---|---:|---:|---:|---:|---:|---:|
| Vorsichtig | 300 | 2.000 | 8.000 | ca. 1.150 € | ca. 9.500 € | ca. 44.800 € |
| Basis | 600 | 5.000 | 20.000 | 3.756 € | 32.880 € | 158.400 € |
| Wachstum | 1.000 | 8.000 | 35.000 | ca. 6.900 € | ca. 68.200 € | ca. 353.600 € |

Die Umsatzunterschiede entstehen hauptsächlich durch MAU, Paid-Conversion und Affiliate-Erlös je aktivem Nutzer. Die Kostenseite muss in jedem Szenario entsprechend angepasst werden.

## 15.9 Break-even-Betrachtung

Bei einer fixen Kostenbasis von 115–135 € pro Monat ist der reine Grundkosten-Break-even bereits mit geringem Umsatz erreichbar. Das bedeutet jedoch nicht, dass damit Gründerarbeit, Marketing, Steuern, variable Nutzungskosten und Investitionen finanziert sind.

Für eine belastbare Deckungsbeitragsrechnung müssen je Tarif ermittelt werden:

- Netto-Aboerlös nach Umsatzsteuer
- Zahlungsgebühren
- tatsächlich genutzte Reiseplanungen
- Kosten je vollständiger Planung
- Companion- und Smalltalk-Kosten
- externe Daten- und Routingkosten
- Affiliate-Erlös je aktivem Free-Nutzer
- Support- und Rückerstattungskosten

Die KI-Kosten bei voller Planungskontingentnutzung liegen nach aktueller Annahme bei 0,06–0,15 € für Free, 0,20–0,50 € für Basic und 0,60–1,50 € für Pro pro Monat. Der tatsächliche Deckungsbeitrag kann erst nach Festlegung der Preise und Messung der realen Nutzung berechnet werden.

## 15.10 Liquiditäts- und Kapitalbedarf

Die laufenden Grundkosten liegen nach den aktuellen Angaben bei 115–135 € monatlich beziehungsweise 1.380–1.620 € jährlich.

Der tatsächliche Kapitalbedarf entsteht vor allem durch einmalige Gründungs- und Beratungskosten, Marketing, KI- und API-Verbrauch, Zahlungsgebühren, mögliche Rückerstattungen, private Lebenshaltungskosten und eine mögliche Gründervergütung.

Der frühere pauschale Kapitalrahmen von 18.000–25.000 € ist bei dieser niedrigen Kostenstruktur nicht automatisch erforderlich. Er muss durch einen monatlichen Liquiditätsplan neu bestimmt werden.

**Empfehlung:** Zunächst ein 12-Monats-Budget mit bestätigten Fixkosten und realen variablen Nutzungskosten erstellen. Private Lebenshaltungskosten und Unternehmensliquidität getrennt ausweisen.

## 15.11 Finanzierungsstrategie

Empfohlene Reihenfolge:

1. **Bootstrap / Eigenleistung:** Entwicklung, Buchhaltung und Marketing soweit möglich selbst übernehmen.
2. **Niedrige Fixkosten:** VPS bedarfsgerecht skalieren und unnötige SaaS-Abonnements vermeiden.
3. **Pay-as-you-go:** KI- und API-Kosten nutzungsabhängig halten und Limits setzen.
4. **Umsatzfinanzierung:** Abo- und Affiliate-Erlöse in Produkt und Reichweite reinvestieren.
5. **Fördermittel prüfen:** Nur Programme berücksichtigen, deren Voraussetzungen tatsächlich erfüllt sind.
6. **Externe Finanzierung:** Erst bei belegtem Wachstum und konkretem Kapitalbedarf erwägen.

Eine Fremdfinanzierung ist für den technischen Start nicht zwingend, sofern Eigenleistung und niedrige Kosten realistisch sind. Private Lebenshaltungskosten und Gründervergütung sind separat zu planen.

# 16. Unit Economics und Steuerungskennzahlen

## 16.1 Produktkennzahlen

- Besucher zu Planungsstart
- Wizard-Abschlussrate
- erfolgreiche Reiseentwürfe
- Anteil gespeicherter Reiseentwürfe
- Zeit bis zum ersten Reiseentwurf
- aktive Reisen pro Nutzer
- Wiederkehrrate nach 7, 30 und 90 Tagen
- Nutzung des Travel Companion
- Anteil der Nutzer, die eine Reise tatsächlich bearbeiten

## 16.2 Monetarisierungskennzahlen

- Free-to-Paid-Conversion
- Plus-/Pro-Verteilung
- monatlich wiederkehrender Umsatz (MRR)
- Kündigungsrate (Churn)
- durchschnittlicher Umsatz je zahlendem Nutzer (ARPPU)
- Affiliate-Klickrate
- Affiliate-Conversion Rate, sofern verfügbar
- Provision je Klick und je aktivem Free-Nutzer
- Storno- und Rückbuchungsquote
- Anteil erfolgreicher Partnerabrechnungen

## 16.3 Kostenkennzahlen

- KI-Kosten je Reiseentwurf
- KI-Kosten je aktivem Nutzer
- Kosten je erfolgreicher Planung
- API-Kosten je Destination-Aufruf
- Hostingkosten je MAU
- Supportaufwand je Nutzer
- Customer Acquisition Cost (CAC)
- Customer Lifetime Value (LTV)
- LTV/CAC-Verhältnis
- Amortisationsdauer der Akquisitionskosten

## 16.4 Zielwerte für die Beta

Die folgenden Werte sind zunächst Mess- und Lernziele, keine bereits erreichten Kennzahlen:

- Wizard-Abschlussrate: mindestens 50 % als erster Optimierungswert
- Anteil erfolgreicher Reiseentwürfe: mindestens 95 % technische Erfolgsquote
- keine kritischen Daten- oder Berechtigungsfehler
- Kosten je Reiseentwurf vollständig messbar
- Nutzerfeedback zu Planqualität überwiegend positiv
- mindestens ein realer Affiliate-Partner end-to-end getestet
- keine unbeabsichtigte Affiliate-Anzeige in Paid-Tarifen
- keine unkontrollierten KI-Ausgaben ohne Validierung

Zielwerte werden nach der Beta anhand tatsächlicher Nutzerdaten angepasst.

---

# 17. Risiken und Gegenmaßnahmen

| Risiko | Auswirkung | Gegenmaßnahme |
|---|---|---|
| Unzuverlässige KI-Ausgaben | Vertrauensverlust | strukturierte Ausgabe, Quellen, Validatoren und Evals |
| Hohe KI-Kosten | negative Marge | Limits, Caching, Modellrouting und Kostenmonitoring |
| Schwache Affiliate-Erlöse | Geschäftsmodell trägt nicht | mehrere Partner, Paid-Abos, reale Tests |
| Partnerzulassung dauert | verzögerte Monetarisierung | Partner früh beantragen, Start ohne Affiliate-Abhängigkeit ermöglichen |
| Fehlende touristische Daten | schlechte Reisequalität | automatisierte Datenpipeline und Qualitätsstatus |
| Lizenzverletzungen | rechtliche Risiken | Quellen- und Lizenzprüfung vor Import |
| Veraltete Öffnungszeiten/Preise | falsche Reiseplanung | Aktualitätsdatum, Verifikationsstatus und keine falschen Garantien |
| Starke Wettbewerber | hohe Akquisitionskosten | fokussierte Zielgruppen und bessere Planungserfahrung |
| Geringe Wiederkehrrate | schwacher LTV | Reiseorganisation, Companion und wiederverwendbare Präferenzen |
| Abhängigkeit von APIs | Ausfälle und Kosten | Adapter, Fallbacks, Caching und Anbieterdiversifikation |
| Datenschutzfehler | Bußgelder und Vertrauensverlust | Datenschutz by Design und fachkundige Prüfung |
| Zu früher Funktionsausbau | Verzögerung und Kosten | Release-Gates und datenbasierte Priorisierung |

---

# 18. Go-to-Market und Release-Checkliste

Vor dem öffentlichen Start müssen mindestens folgende Bedingungen erfüllt sein:

## Produkt
- [ ] Nutzer kann Destinationen entdecken.
- [ ] Nutzer kann ohne Registrierung eine Reise planen.
- [ ] Reiseentwurf ist strukturiert und validiert.
- [ ] Nutzer kann Entwurf bearbeiten.
- [ ] Registrierung übernimmt den Entwurf korrekt.
- [ ] Reisen können gespeichert und wieder geöffnet werden.
- [ ] Karten- und Timeline-Ansicht sind mobil nutzbar.
- [ ] Travel Companion schlägt Änderungen vor, überschreibt aber nicht ohne Zustimmung.

## Destination-Daten
- [ ] Europaweiter geografischer Import ist dokumentiert.
- [ ] Datenquellen und Lizenzen sind geprüft.
- [ ] Destinationen sind über Namen und Koordinaten auffindbar.
- [ ] POIs können bedarfsgerecht ergänzt werden.
- [ ] Duplikate werden erkannt.
- [ ] Herkunft und Aktualität werden gespeichert.
- [ ] Importjobs sind wiederholbar und überwacht.

## Affiliate
- [ ] Mindestens ein Partner ist real zugelassen.
- [ ] Zugangsdaten sind sicher gespeichert.
- [ ] Partneradapter und Linkgenerierung sind getestet.
- [ ] Affiliate-Links sind gekennzeichnet.
- [ ] Redirects sind gegen offene Weiterleitungen geschützt.
- [ ] Klicktracking ist datenschutzkonform.
- [ ] Paid-Tarife zeigen keine Affiliate-Angebote.
- [ ] Conversion-Reporting ist dokumentiert, sofern Partnerdaten vorliegen.

## Billing
- [ ] Mollie Checkout funktioniert.
- [ ] Webhooks sind abgesichert und idempotent.
- [ ] Abonnementstatus ist korrekt.
- [ ] Upgrade, Downgrade und Kündigung sind getestet.
- [ ] Tarifrechte werden serverseitig erzwungen.
- [ ] KI-Limits greifen zuverlässig.

## Betrieb und Recht
- [ ] Produktionsdeployment ist reproduzierbar.
- [ ] Messenger-Worker laufen stabil.
- [ ] Backups und Restore sind getestet.
- [ ] Monitoring und Fehlertracking sind aktiv.
- [ ] Datenschutz und Impressum sind geprüft.
- [ ] Consent und Tracking sind geprüft.
- [ ] Supportkontakt ist vorhanden.
- [ ] Kritische E2E-Tests sind grün.

---

# 19. Strategische Entscheidungen und offene Punkte

Vor einer verbindlichen Unternehmens- oder Finanzierungsplanung müssen folgende Entscheidungen getroffen werden. Bereits entschieden ist die KI-Plattform: Mistral mit Mistral Small als Standardmodell und Mistral Medium für Reiseplanungen (Abschnitt 10.7); offen ist allein deren technische Umstellung vor dem Livegang.

1. **Endgültige Preise:** 7,99 € Plus und 14,99 € Pro zunächst als Hypothese testen.
2. **KI-Kontingente:** erst nach Kostenmessung final festlegen.
3. **Affiliate-Partner:** konkrete Programme auswählen und Zulassung beantragen.
4. **Datenquellen:** Lizenz- und Kostenprüfung für GeoNames, OpenStreetMap, Wikidata, POI-, Routing- und kommerzielle Anbieter.
5. **Marktstart:** Deutschland zuerst oder direkt mehrsprachiger EU-Start.
6. **Rechtsform und Steuer:** mit Steuerberatung anhand tatsächlicher Umsätze und Haftungsanforderungen festlegen.
7. **Gründervergütung:** festlegen, ob der Start nebenberuflich ohne Auszahlung oder mit laufendem Finanzierungsbedarf erfolgt.
8. **Finanzierung:** Bootstrap-Rahmen von 18.000–25.000 € durch konkrete Kostenangebote validieren.
9. **B2B-Phase:** erst nach B2C-Nachweis entscheiden, ob und wie VisionGastro.de/GastroOS-MCP angebunden wird.

---

# 20. Abschließende Bewertung und Empfehlung

YourTrip besitzt mit der bestehenden Symfony-Anwendung bereits eine brauchbare technische Grundlage für ein eigenständiges B2C-Produkt. Die zentrale Herausforderung liegt nicht darin, noch mehr KI-Agenten zu entwickeln. Entscheidend ist, aus den vorhandenen Komponenten ein verlässliches, wirtschaftlich tragfähiges und nutzerfreundliches Produkt zu machen.

Die wichtigsten Erfolgsfaktoren sind:

1. **Datenqualität:** Europaweite geografische Basis und zuverlässige touristische Informationen.
2. **Planungsqualität:** realistische Tagesabläufe und nachvollziehbare Empfehlungen.
3. **Nutzererlebnis:** einfacher Einstieg, mobile Bedienung und editierbare Reisepläne.
4. **Monetarisierung:** klare Trennung zwischen Free mit Affiliate und Paid ohne Affiliate.
5. **Kostenkontrolle:** KI- und API-Kosten je erfolgreicher Reise messbar halten.
6. **Wiederkehr:** YourTrip muss auch nach der ersten Planung während der Reise und bei zukünftigen Reisen nützlich bleiben.
7. **Fokussierung:** B2C zuerst; B2B erst nach belegtem Produkt-Markt-Fit.

**Empfohlene nächste Priorität:** Den bestehenden Code nicht neu schreiben. Zuerst Release-Blocker schließen, anschließend den automatisierten Destination-Aufbau, die Affiliate-Partnerintegration und Mollie-Billing fertigstellen. Danach eine geschlossene Beta durchführen und die tatsächlichen Kosten- und Nutzungsdaten in die Finanzplanung übernehmen.

---

# Anhang A – Finanzmodell: Rechenlogik

Alle Beträge in Euro. Jahresumsätze sind modellierte Nettowerte.

## Basisformeln

**Aboerlös pro Jahr**

`durchschnittliche Paid-Nutzer × 8,20 € × 12`

**Affiliate-Erlös pro Jahr**

`durchschnittliche MAU × Affiliate-Erlös je MAU × 12`

**Operatives Ergebnis**

`Aboerlös + Affiliate-Erlös – Betriebskosten`

**Vereinfachter monatlicher Erlösbeitrag pro MAU**

`Paid-Conversion × Netto-Aboerlös je Paid-Nutzer + Affiliate-Erlös je MAU`

## Basisszenario

| Kennzahl | Jahr 1 | Jahr 2 | Jahr 3 |
|---|---:|---:|---:|
| MAU durchschnittlich | 600 | 5.000 | 20.000 |
| Paid-Nutzer durchschnittlich | 25 | 200 | 1.000 |
| Aboerlös | 2.460 € | 19.680 € | 98.400 € |
| Affiliate-Erlös | 1.296 € | 13.200 € | 60.000 € |
| Umsatz | 3.756 € | 32.880 € | 158.400 € |
| Kosten | 13.800 € | 36.000 € | 105.000 € |
| Ergebnis | –10.044 € | –3.120 € | +53.400 € |

## Szenariodefinition

- **Vorsichtig:** langsame Nutzergewinnung, niedrigere Paid-Conversion und geringere Affiliate-Erlöse.
- **Basis:** schrittweise organische Reichweite, funktionierende Partner und moderate Paid-Conversion.
- **Wachstum:** erfolgreiche Content- und Partnerdistribution, stärkere Wiederkehr und bessere Conversion. Dieses Szenario erfordert entsprechend höhere Marketing-, Support- und Infrastrukturkosten.

---

# Anhang B – Quellen- und Annahmenstatus

## Aus dem YourTrip-Repository übernommen (verifiziert am 28. November 2026, Commit `51c43a3`)

- Produktvision und Zielgruppe
- Produktprinzipien
- Nutzerabläufe und Funktionsumfang
- Symfony-7.4-/PHP-8.4-Stack mit Twig, Doctrine ORM 3, PostgreSQL 16 und Messenger (Doctrine-Transport)
- Ist-Stand des Frontends: manuelles CSS; Tailwind/Stimulus zurückgestellt
- KI-Planungsworkflow, strikte JSON-Validierung, Plausibilitätsprüfung und deterministischer Fallback
- Nutzungserfassung je Generierung (`AiGenerationUsage`)
- Implementierter GeoNames-Basisimport und OSM/Overpass-Anreicherung mit Lizenzen (CC BY 4.0, ODbL)
- Affiliate-Architektur mit Status-Lifecycle, verschlüsselten Credentials, Travelpayouts-Adapter und Redirect-Sicherheit
- Konto-Funktionen (Verifikation, Reset, Export, Löschung), Rate Limiting, Health-Endpunkte, Deployment-Check, Backup-/Restore-Skripte
- Roadmap, offene Arbeitspakete (AP-1 bis AP-12), Betreiber-Aufgaben (H-1 bis H-7) und Nicht-Ziele für Release 1
- Qualitätssicherungs- und Betriebsanforderungen (PHPStan Level 9, Composer Audit, PHPUnit gegen SQLite und PostgreSQL, Playwright-E2E)

## Aus den bisherigen Produktentscheidungen übernommen

- B2C als erste Produktphase
- Free-Tarif mit Affiliate-Angeboten
- Paid-Tarife ohne Affiliate-Angebote
- Plus und Pro als Tarifstufen
- Mollie als vorgesehener Zahlungsanbieter
- GlitchTip als Monitoring-Baustein
- europaweiter Destination-Aufbau ohne manuelle Komplett-CSV
- KI-Plattform Mistral mit Mistral Small als Standardmodell und Mistral Medium für Reiseplanungen (Abschnitt 10.7)
- B2B erst in einer späteren Phase, im Kontext von VisionGastro.de/GastroOS-MCP

## Als Planungsannahmen ergänzt

- konkrete Tarifpreise
- KI-Preisbasis Mistral Small 4 und Mistral Medium 3.5 (Stand November 2026, Abschnitt 10.7)
- gewichteter durchschnittlicher Abo-Nettoerlös
- MAU- und Paid-Nutzer-Ziele
- Affiliate-Erlös je MAU
- Kostenbudgets mit niedriger Fixkostenbasis und variablen KI-Kosten
- Umsatz- und Ergebnisplanung
- Kapitalrahmen
- Break-even-Rechnung
- zusätzliche Zeitplanung ab dem aktuellen Entwicklungsstand

Diese Annahmen sind vor einer externen Verwendung zu validieren. Für Bank, Förderstelle oder Investor sollte zusätzlich ein monatlicher Liquiditätsplan für mindestens 24 Monate, eine Gründer-/Personalkostenplanung und eine belegte Markt- und Wettbewerbsanalyse erstellt werden.
