# AFFILIATE_PARTNERS – Integrationsdokumentation für YourTrip

**Status:** laufend gepflegt · **Letzte Aktualisierung:** 2026-11-28
**Gültigkeit:** Dieses Dokument beschreibt, welche Affiliate-Partner in YourTrip integriert sind, welche Schritte der Betreiber manuell erledigen muss und welche Werte danach in YourTrip eingetragen werden.

## Grundsätze

1. **Registrierung, Vertragsannahme und Freigabe erfolgen immer manuell durch den Betreiber beim Partner.** YourTrip automatisiert keine Anmeldungen, akzeptiert keine Verträge und markiert niemals eigenständig einen Partner als freigegeben.
2. **Kein Scraping, keine undokumentierten Endpunkte, keine erfundenen Parameter.** Es werden ausschließlich offizielle Registrierungsseiten, Linkwerkzeuge und öffentlich dokumentierte APIs verwendet.
3. **Keine Affiliate-Integration ist "live", bis der Partner in YourTrip den Status `active` erreicht hat** – das erfordert eine vollständige Konfiguration, einen erzeugten Testlink und eine explizite Bestätigung des Testlinks durch den Betreiber (siehe Onboarding-Assistent unter `/admin/affiliate`).
4. **Klicks sind keine Conversions.** Conversions/Provisionen werden nur angezeigt, wenn ein offizieller, erlaubter Import existiert. YourTrip schätzt keine Umsätze.
5. Grundlage für Priorisierung und Ausbaustufen ist der Implementierungsauftrag (`docs/IMPLEMENTIERUNGSAUFTRAG.md`); offene technische Ausbaustufen liegen im Aufgabenplan des Coding-Agenten (`docs/AI_AGENT_TASKPLAN.md`, AP-8), manuelle Partner-Schritte im Betreiber-Aufgabenplan (`docs/FINAL_TASKS_HUMAN.md`).

## Onboarding-Prozess (im Admin-Bereich `/admin/affiliate`)

1. **Partner hinzufügen:** Katalogpartner auswählen (bringt Registrierungslink, Checkliste und Felddefinitionen mit) oder individuellen Partner im manuellen Modus anlegen. Erlaubte HTTPS-Zielhosts definieren (Komma-Liste, keine Wildcards, nur HTTPS).
2. **Registrierung beim Partner (manuell):** Der Betreiber öffnet die offizielle Registrierungsseite, registriert sich, akzeptiert die Bedingungen und wartet ggf. auf die Freigabe. Status in YourTrip: `registration_started` → `pending_approval` → `approved` (jeweils vom Betreiber gesetzt).
3. **Konfiguration eintragen:** Nach Freigabe trägt der Betreiber die vom Partner erhaltenen IDs/Tokens in YourTrip ein. Secret-Felder werden AES-256-GCM-verschlüsselt gespeichert (`AFFILIATE_ENCRYPTION_KEY`, siehe `SECURITY.md`) und nie im Klartext zurückgegeben.
4. **Verbindung testen:** sofern der Partner eine getestete offizielle API bereitstellt (aktuell Travelpayouts).
5. **Testlink erzeugen/öffnen/bestätigen:** automatische Erzeugung (API-Modus) oder Hinterlegen eines vom Partner erzeugten Links (manueller Modus). Der Betreiber öffnet den Link, prüft die Funktion und bestätigt ihn in YourTrip.
6. **Aktivieren:** Erst nach Bestätigung des Testlinks kann der Partner auf `active` gesetzt werden. Ab dann werden Angebote mit Tracking-Link veröffentlicht; pausierte Partner werden nicht mehr beworben.

## Statusmodell

`not_started → registration_started → pending_approval → approved → credentials_missing → configured → testing → active → paused` sowie `rejected` und `error` (Details und Übergangsregeln: `src/Affiliate/PartnerStatus.php`). Statuswechsel werden validiert, mit Zeitstempel und Akteur im Audit-Log (`affiliate_audit_log`) protokolliert. `active` erfordert: vollständige Konfiguration, erzeugten und bestätigten Testlink.

## Link-Modi

| Modus | Beschreibung | Implementierung |
|---|---|---|
| `deeplink_api` | Ziel-URL wird über eine offizielle Partner-API in einen Affiliate-Link umgewandelt | Travelpayouts-Adapter (`src/Affiliate/Travelpayouts/`) |
| `template` | Dokumentierte Tracking-Parameter werden deterministisch an die Ziel-URL angehängt (keine Dubletten, Query/Fragment bleiben erhalten) | `src/Affiliate/TemplateLinkBuilder.php` (generisch; aktuell kein Katalogpartner im Template-Modus verifiziert) |
| `manual` | Betreiber hinterlegt den vom Partner erzeugten Affiliate-Link; YourTrip validiert HTTPS + Host-Freigabe und integriert ihn in Redirect/Tracking | Alle nicht automatisierten Partner |

Gespeichert werden getrennt: kanonische Ziel-URL (`affiliate_offer.target_url`), generierter Affiliate-Link (`affiliate_url`), Linktyp und Builder-Version, Sub-ID, Partner, Erstellungs- und Prüfzeitpunkt.

## Partnerkatalog

Der Katalog liegt in `config/packages/affiliate.yaml` und ist die verbindliche Quelle für Registrierungslinks, Checklisten, Credential-Felder und Link-Modi im Admin-Onboarding.

### Travelpayouts – priorisiert, Adapter implementiert

- **Offizielle Registrierungsseite:** https://www.travelpayouts.com/
- **Netzwerk:** eigenes Netzwerk (Travelpayouts), viele Markenprogramme (Flüge, Hotels, Transfers, Mietwagen, Touren u. a.)
- **Linktyp:** Deeplink-API
- **Offizielle technische Dokumentation:** „API for Travelpayouts partner links" – https://support.travelpayouts.com/hc/en-us/articles/25289759198226-API-for-Travelpayouts-partner-links
- **Verifizierte Integrationsweise (letzte Verifikation: 2026-11-28, offizielle Doku):**
  - `POST https://api.travelpayouts.com/links/v1/create`
  - Header `X-Access-Token` mit dem API-Token aus dem Travelpayouts-Profil
  - Body: `{"trs": <Projekt-ID>, "marker": <Partner-ID>, "shorten": false, "links": [{"url": <Ziel-URL>, "sub_id": <optional>}]}` (YourTrip nutzt `shorten: false`, um langfristig verfolgbare Langlinks zu erhalten)
  - Antwort: `result.links[0]` mit `code` (`success`/`failed`), `partner_url`, ggf. `message`
  - Limits laut offizieller Doku: max. 100 Anfragen/Minute je Marker, max. 10 Links pro Anfrage; einige Marken sind von der API ausgeschlossen (laut Doku u. a. Kiwi.com, HolidayTaxis, Ticketmaster, Priority Pass, Indrive)
- **Einzutragende Werte in YourTrip:** Partner-ID/Marker (nicht geheim), Projekt-ID `trs` (nicht geheim), API-Token (verschlüsselt), Test-Ziel-URL einer verbundenen Marke (für Verbindungstest und Testlink)
- **Tracking-Daten an den Partner:** Ziel-URL, Marker, Projekt-ID, optional pseudonyme Sub-ID (z. B. `yourtrip_offer_1`) – niemals personenbezogene Daten
- **Bedingungen/Cookies/Provisionen:** je Markenprogramm unterschiedlich; manuell im Travelpayouts-Konto prüfen
- **Integrationsstatus im Code:** Adapter implementiert (`TravelpayoutsApiClient`, `TravelpayoutsLinkBuilder`, `TravelpayoutsConnectionTester`, `TravelpayoutsAdapter`), getestet mit HTTP-Mocks; **nicht als live bestätigt** – Live-Betrieb erfordert echte Registrierung/Freigabe und einen erfolgreichen Testlink durch den Betreiber

### Booking.com – dokumentiert, manueller Modus

- **Offizielle Affiliate-Seite:** https://www.booking.com/affiliate-program/v2/index.html · Partnerships Hub: https://partnerships.booking.com/
- **Netzwerk:** Anmeldung laut offizieller Seite über Affiliate-Netzwerke; derzeit wird CJ als Anmelderoute genannt (je nach Markt/Verfügbarkeit prüfen; Awin-Programm laut Herstellerkommunikation ausgelaufen bzw. marktabhängig – vor Anmeldung manuell verifizieren)
- **Linktyp:** vom Netzwerk bereitgestellte Link-Tools (Textlinks/Deeplinks)
- **Einzutragende Werte in YourTrip:** keine automatische API-Konfiguration; Affiliate-Links vom Netzwerk-Tool manuell als Angebot hinterlegen (Host-Freigabe im Partner pflegen)
- **Integrationsstatus:** nur Katalog/Checkliste; kein automatisierter Adapter
- **Letzte Verifikation der Angaben:** 2026-11-28 (offizielle Seite + Marktkommunikation; Netzwerkverfügbarkeit vor Anmeldung prüfen)

### GetYourGuide – dokumentiert, manueller Modus

- **Offizielle Partnerseite:** https://partner.getyourguide.com/
- **Netzwerk:** eigenes Partnerprogramm (Details in der Partner-Console nach Anmeldung)
- **Linktyp:** laut offizieller Partnerunterlagen prüfen (Textlinks/Deeplinks); vor einer Adapter-Implementierung verifizieren
- **Integrationsstatus:** Katalog/Checkliste; manueller Modus
- **Letzte Verifikation:** 2026-11-28 (offizielle Partnerseite erreichbar; Linkwerkzeuge manuell zu prüfen)

### Expedia Group Travel Creator – dokumentiert, manueller Modus

- **Offizielle Anmeldeseite:** https://join.expedia.com/creator (vor Nutzung manuell verifizieren)
- **Netzwerk:** Expedia Group Creator Hub
- **Linktyp:** Link Builder im Creator Hub gemäß aktueller offizieller Dokumentation prüfen
- **Integrationsstatus:** Katalog/Checkliste; manueller Modus
- **Letzte Verifikation:** 2026-11-28 (Angaben vor Anmeldung erneut prüfen)

### Lufthansa – dokumentiert, manueller Modus

- **Offizielle Affiliate-Seite:** Lufthansa-Website, Affiliate-Bereich (https://www.lufthansa.com/)
- **Netzwerk:** offizielle Seite nennt Awin, CJ und Tradedoubler
- **Linktyp:** Deeplink-Werkzeuge des gewählten Netzwerks
- **Integrationsstatus:** Katalog/Checkliste; manueller Modus; Netzwerkwahl manuell klären
- **Letzte Verifikation:** 2026-11-28

### Auto Europe – dokumentiert, manueller Modus

- **Offizielle Seite:** https://www.autoeurope.de/ (Affiliate-Angebot dort prüfen)
- **Linktyp:** bereitgestellte Buchungstools/Links vor Adapter-Implementierung verifizieren
- **Integrationsstatus:** Katalog/Checkliste; manueller Modus
- **Letzte Verifikation:** 2026-11-28

### World Nomads – dokumentiert, manueller Modus

- **Offizielle Partnerseite:** https://www.worldnomads.com/affiliate (Anmeldung laut offizieller Seite über CJ)
- **Integrationsstatus:** Katalog/Checkliste; manueller Modus
- **Letzte Verifikation:** 2026-11-28

### AXA Schengen – dokumentiert, manueller Modus

- **Offizielle Seite:** https://www.axa-schengen.com/ (Anmeldung laut offizieller Seite über Tradedoubler)
- **Integrationsstatus:** Katalog/Checkliste; manueller Modus
- **Letzte Verifikation:** 2026-11-28

## Offene Ausbaustufen (Stand 2026-11-28)

- Dublettenprüfung für Angebote, optionales Reisezeitraum-/Saison-Feld und Link-Health-Check: geplant in `docs/AI_AGENT_TASKPLAN.md` (AP-8).
- Angebotsimport aus offiziellen Feeds/APIs: erst nach Freigabe und Klärung der Nutzungsbedingungen durch den Betreiber (AP-8, H-7).
- Conversion-Import (Travelpayouts-Reports): erst nach Klärung von Report-API-Zugang und Nutzungsbedingungen (AP-8, H-7).
- Weitere Adapter (Booking.com/CJ, GetYourGuide, Expedia Creator): erst nach manueller Verifikation der offiziellen Linkwerkzeuge durch den Betreiber (H-2).

## Conversions und Provisionen

Für Travelpayouts existiert ein Report-/Statistics-Zugang im Partnerkonto; ein automatisierter Conversion-Import ist **nicht implementiert**, da die konkrete Report-API-Nutzung und die Nutzungsbedingungen je Programm vor der Implementierung zu verifizieren sind (`AffiliateConversionImporterInterface` ist als Erweiterungspunkt vorbereitet). Klicks werden ausschließlich als Klicks gezählt und datensparsam protokolliert (keine IP, kein Referrer, keine User-ID).

## Sicherheit und Datenschutz (Kurzfassung)

- Redirects ausschließlich HTTPS, Host-Allowlist (normalisiert, IDN→ASCII wo verfügbar, keine Wildcards), CRLF-Injektion wird abgewiesen, Netzwerk-Redirect-Hosts werden erst nach verifizierter Linkgenerierung akzeptiert.
- Secrets AES-256-GCM-verschlüsselt in `affiliate_partner.secrets`; Schlüssel (`AFFILIATE_ENCRYPTION_KEY`) liegt außerhalb der Datenbank.
- Sub-IDs sind pseudonym (z. B. `yourtrip_offer_<id>`), enthalten keine personenbezogenen Daten.
- Alle Admin-Aktionen mit CSRF-Schutz und `ROLE_ADMIN`; Änderungen im Audit-Log.
- Details: `SECURITY.md`, `ARCHITECTURE.md`, `DATABASE.md`.
