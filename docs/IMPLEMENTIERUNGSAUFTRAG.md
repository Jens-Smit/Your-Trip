# Implementierungsauftrag: YourTrip Release-Finalisierung und automatisiertes Affiliate-System

> **Ziel:** Setze die offenen Release-Arbeiten in YourTrip um und erweitere das bestehende Affiliate-Grundgerüst zu einem sicheren, administrierbaren und automatisierbaren Affiliate-System. Arbeite direkt im vorhandenen Repository. Bewahre die bestehende Symfony-Architektur und bereits funktionierende Features.
>
> **Verbindliche Projektdokumentation:** `docs/YourTrip_Release_Readiness_Audit.md`, `ARCHITECTURE.md`, `AI_ARCHITECTURE.md`, `DATABASE.md`, `ROADMAP.md`, `feature-status.md` sowie die neue `docs/AFFILIATE_PARTNERS.md`.

---

## 1. Rolle und Arbeitsweise

Du arbeitest als Senior Symfony/PHP Engineer, Security Engineer und technischer Product Engineer.

1. Prüfe zuerst den aktuellen Repository-Stand. Verlasse dich nicht blind auf diesen Prompt oder ältere Audit-Aussagen.
2. Lies die oben genannten Dokumente und gleiche jede Anforderung mit dem tatsächlich vorhandenen Code ab.
3. Erstelle vor Änderungen eine kurze Bestandsaufnahme mit bereits erledigten, teilweise erledigten und offenen Punkten.
4. Implementiere in kleinen, nachvollziehbaren Schritten. Keine bloßen TODO-Kommentare, Attrappen oder nicht funktionsfähigen Demo-Integrationen.
5. Erhalte bestehende öffentliche Routen und Daten. Wenn Änderungen inkompatibel sind, schreibe eine sichere Doctrine-Migration und dokumentiere die Umstellung.
6. Keine unnötige Neuschreibung, keine Microservices und kein Framework-Wechsel.
7. Verwende die im Repository festgelegten PHP-/Symfony-Versionen und prüfe Composer-Lockfile und tatsächliche Laufzeit, bevor du Abhängigkeiten aktualisierst.
8. Keine erfundenen API-Endpunkte, API-Felder, Partner-IDs, Provisionssätze oder Tracking-Parameter. Nutze offizielle Partnerdokumentation. Wenn eine Information nicht verifizierbar ist, dokumentiere sie als manuell zu klären.
9. Keine Affiliate-Registrierung im Namen des Betreibers automatisieren. Die Anmeldung, Vertragsannahme, Identitäts-/Unternehmensprüfung und Freigabe erfolgen durch den Betreiber beim jeweiligen Partner. YourTrip unterstützt den Prozess und wird erst nach bestätigter Freigabe aktiviert.
10. Frage nur dann nach Zugangsdaten oder Geschäftsentscheidungen, wenn die Umsetzung ohne diese tatsächlich nicht fortgesetzt werden kann. Verwende bis dahin sichere Konfigurationsfelder und dokumentierte Platzhalter.

## 2. Ergebnis und Definition of Done

Am Ende müssen vorliegen:

- funktionsfähiger, getesteter Release-Kandidat für YourTrip;
- vollständig nutzbarer Admin-Bereich für Affiliate-Partner und Affiliate-Angebote;
- geführter Partner-Onboarding-Prozess mit Statusverwaltung;
- automatische Erstellung von Affiliate-Links aus normalen Ziel-URLs nach erfolgreicher Partnerfreigabe und Konfiguration;
- Adapterarchitektur für unterschiedliche Netzwerke und direkte Partnerprogramme;
- sichere Speicherung von Zugangsdaten und Tracking-IDs;
- nachvollziehbares Klicktracking und – nur wenn technisch und vertraglich verfügbar – Conversion-/Provisionsimport;
- `docs/AFFILIATE_PARTNERS.md` als dauerhafte, gepflegte Integrationsdokumentation;
- Tests, Migrationen, Betriebsdokumentation und aktualisierte Projektstatusdateien.

Ein Partner darf erst als **aktiv** gelten, wenn seine Registrierung/Freigabe vom Betreiber bestätigt, die Integration vollständig konfiguriert und ein Testlink erfolgreich validiert wurde.

---

# Teil A – Release-Lücken schließen

## 3. Release-Audit als verbindliche Arbeitsliste

Arbeite `docs/YourTrip_Release_Readiness_Audit.md` systematisch ab. Prüfe zuerst, welche dort genannten Punkte im aktuellen Repository bereits umgesetzt sind. Aktualisiere das Audit nach jeder abgeschlossenen Phase mit Status, Datum, betroffenen Dateien und Testergebnis.

Prioritäten:

- **P0:** Sicherheits-, Datenverlust-, Produktionsstart- und Kernprozess-Blocker.
- **P1:** Für einen nutzbaren öffentlichen MVP erforderliche Funktionen.
- **P2:** Verbesserungen, die nach dem ersten stabilen Release folgen können.

Nicht blind alle P2-Funktionen vorziehen. Der erste Release muss einen klaren, stabilen Kernumfang haben.

## 4. Produktionsbetrieb und Infrastruktur

Prüfe und implementiere, soweit noch offen:

- sichere Trennung von `.env`, `.env.local`, `.env.example` und produktiven Deployment-Secrets;
- keine echten Secrets im Git-Repository oder Docker-Image;
- sichere Produktionswerte für `APP_ENV=prod`, `APP_DEBUG=0`, `APP_SECRET`, Datenbank, Messenger und KI-Provider;
- verbindliche Docker-/Compose-Produktionskonfiguration;
- Webroot ausschließlich `public/`;
- korrekte Apache-/Webserver-Fallback-Konfiguration auf Symfony Front Controller;
- Healthchecks und sinnvolle Startreihenfolge;
- Datenbank-Backups sowie dokumentierten Restore-Test;
- strukturierte Logs, Fehlertracking und Monitoring;
- reproduzierbare CI- und Deployment-Schritte.

### Messenger / asynchrone Reisegenerierung

Prüfe den aktuellen Messenger-Transport, die Migration und Compose-Konfiguration. Stelle sicher:

- erforderliche Messenger-Tabellen werden über Doctrine-Migrationen angelegt;
- ein dauerhafter Worker läuft in Produktion;
- Worker kann kontrolliert neu gestartet werden und beendet sich bei Deployments sauber;
- Retry-/Failure-Transport und Fehlerbehandlung sind konfiguriert;
- fehlgeschlagene Nachrichten sind nachvollziehbar und administrierbar;
- Reiseplanung funktioniert auch bei Worker-Neustart und temporären Provider-Ausfällen;
- kein asynchroner Prozess wird nur im Webrequest simuliert.

## 5. Datenbank und Datenbestand

- Doctrine-Migrationen sind die einzige reguläre Schemaänderungsmethode.
- Leere PostgreSQL-Datenbank muss reproduzierbar aufbaubar sein.
- Schema-Validierung wird in CI ausgeführt.
- Seed-/Importprozess für Destinationen und Places ist idempotent und dokumentiert.
- Keine ungeprüften oder erfundenen touristischen Daten veröffentlichen.
- Datenquelle, Lizenz/Nutzungsbedingungen, Aktualisierungszeitpunkt und Herkunft der importierten Daten nachvollziehbar speichern, soweit relevant.
- Importfehler müssen sichtbar sein und dürfen keine bestehenden korrekten Daten stillschweigend überschreiben.

## 6. Reiseplanung und KI-Qualität

Prüfe die gesamte Nutzerreise vom Planungsformular bis zum gespeicherten Reiseplan.

- KI-Ausgaben bleiben strikt DTO-/Schema-validiert.
- KI-Pflicht (aktualisiert): Eine Reiseplanung ohne KI ist nicht möglich;
  der frühere deterministische Fallback wurde entfernt (siehe feature-status.md).
- Keine erfundenen Öffnungszeiten, Preise, Verfügbarkeiten, Adressen oder Entfernungen als Tatsachen ausgeben.
- Externe Fakten müssen aus einer nachvollziehbaren Datenquelle stammen und einen Aktualitätsstatus besitzen.
- Fehler und Timeouts externer Provider werden nutzerfreundlich behandelt.
- KI-Kosten, Modell, Laufzeit, Fallback-Nutzung und Fehler werden datensparsam erfasst.
- Prüfe Reiseentwürfe auf Zeitüberschneidungen, Distanzen, Öffnungszeiten (wenn Daten verfügbar), Budget und leere Tage.
- Ergänze Regressionstests mit realistischen Beispielreisen.

## 7. Konten, Datenschutz und Sicherheit

Prüfe und vervollständige nach Audit:

- CSRF-Schutz aller zustandsändernden Formulare und Endpunkte;
- serverseitige Validierung sämtlicher Benutzereingaben;
- Zugriffskontrolle auf Reisen und private Daten;
- Rate Limiting für Login, Registrierung, KI-Generierung, Companion und Affiliate-Endpunkte;
- E-Mail-Verifikation, Passwort-Reset und sichere Kontolöschung, soweit im Releaseumfang vorgesehen;
- Datenexport und Löschung personenbezogener Daten;
- Aufbewahrungs- und Löschfristen;
- Datenschutztexte anhand realer Provider, Datenflüsse, Cookies und Tracking-Technologien;
- keine Speicherung unnötiger IP-Adressen, Referrer oder sensibler Trackingdaten;
- sichere externe HTTP-Aufrufe und SSRF-Schutz;
- Content Security Policy und sichere HTTP-Header, soweit kompatibel.

Rechtliche Texte nicht als Rechtsberatung ausgeben. Platzhalter müssen vor Livegang klar sichtbar sein und dürfen nicht als fertige Rechtstexte erscheinen.

## 8. Frontend und End-to-End-Prozesse

- Mobile-first und responsive Umsetzung der Kernseiten.
- Einheitliche Navigation, Formulare, Statusmeldungen und Fehlerzustände.
- Landingpage und Destination-Seiten mit realen, lizenzierten Inhalten.
- Reise-Wizard vollständig per Tastatur und auf mobilen Geräten bedienbar.
- Reiseübersicht, Tagesplan und Aktivitäten konsistent darstellen.
- Affiliate-Angebote sichtbar als Werbung/Partnerangebot kennzeichnen.
- Externe Links verständlich beschriften.
- Accessibility-Basics (semantisches HTML, Labels, Fokus, Kontrast) prüfen.
- E2E-Test mindestens für: Registrierung/Login, Reise planen, Reise speichern, Reise öffnen/bearbeiten und Affiliate-Link öffnen.

---

# Teil B – Affiliate-System produktionsfähig machen

## 9. Ist-Zustand berücksichtigen

Im bisherigen Repository bestehen bereits:

- `AffiliatePartner` mit Name, `allowedHosts` und Aktiv-Status;
- `AffiliateOffer` mit Partner, Titel, Kategorie, `targetUrl` und Aktiv-Status;
- `AffiliateClick` mit Angebot und Klickzeitpunkt;
- `AffiliateRedirectResolver` mit HTTPS- und Host-Allowlist-Prüfung;
- `AffiliateController` mit `/out/affiliate/{id}` und Klicktracking.

Diese Basis ist zu erweitern, nicht parallel neu zu implementieren.

Die derzeitige Struktur reicht noch nicht für Partner-Onboarding und automatische Linkgenerierung. Insbesondere fehlen ein Netzwerk-/Partneradapter, Tracking-Konfiguration, Link-Builder, Zugangsdatenverwaltung, Angebotsimport, Admin-UI, Statusmodell und Conversion-Reporting.

## 10. Zielprozess: Betreiber meldet sich an, YourTrip übernimmt danach

Implementiere im Admin-Bereich einen geführten Workflow:

1. Betreiber öffnet **Affiliate → Partner hinzufügen**.
2. Er wählt einen vorhandenen Partner aus dem Partnerkatalog oder legt einen individuellen Partner an.
3. YourTrip zeigt die aktuelle offizielle Registrierungsseite und eine Checkliste für die Anmeldung.
4. Betreiber registriert sich selbst beim Partner/Netzwerk und akzeptiert dort die Vertragsbedingungen.
5. Betreiber wartet auf Freigabe, falls diese erforderlich ist.
6. Nach Freigabe trägt er in YourTrip die vom Partner erhaltenen IDs, Zugangsdaten oder Trackingdaten ein. Je nach Integration sind das beispielsweise Publisher-ID, Advertiser-/Program-ID, API-Key, API-Secret, Deeplink-Tool-ID oder Tracking-Sub-ID. Nur tatsächlich erforderliche Felder anzeigen.
7. YourTrip prüft die Konfiguration, verschlüsselt Geheimnisse und testet die Verbindung, sofern der Partner eine API bereitstellt.
8. YourTrip erstellt automatisch einen Test-Affiliate-Link aus einer normalen Ziel-URL.
9. Betreiber bestätigt den Test und aktiviert den Partner.
10. Ab dann können Angebote automatisch mit dem korrekten Tracking-Link veröffentlicht werden.

**Wichtig:** Registrierung und Freigabe beim Partner können nicht durch YourTrip fingiert oder automatisiert werden. Das System darf einen Partner nicht eigenständig als freigegeben markieren.

## 11. Partnerstatus und Onboarding

Führe einen eindeutigen Status-Lifecycle ein, zum Beispiel:

- `not_started`
- `registration_started`
- `pending_approval`
- `approved`
- `credentials_missing`
- `configured`
- `testing`
- `active`
- `paused`
- `rejected`
- `error`

Statuswechsel müssen validiert und mit Zeitstempel protokolliert werden. Ein Status `active` ist nur nach bestandenen Pflichtprüfungen möglich. Speichere Ablehnungs-/Fehlergründe ohne sensible Zugangsdaten.

Im Admin-Dashboard anzeigen:

- Partnername und Netzwerk;
- Programm-/Publisher-ID, soweit nicht geheim;
- Onboardingstatus;
- Freigabedatum und letzte Prüfung;
- Linkgenerierungsmodus;
- Anzahl aktiver Angebote;
- Klicks im Zeitraum;
- Conversions/Umsatz nur wenn verlässlich importiert;
- letzte Synchronisierung und Fehlermeldung.

## 12. Adapter- und Link-Builder-Architektur

Implementiere eine erweiterbare Architektur, z. B.:

- `AffiliateProviderInterface`
- `AffiliateLinkBuilderInterface`
- `AffiliateNetworkAdapterInterface`
- `AffiliateConnectionTesterInterface`
- `AffiliateOfferImporterInterface`
- `AffiliateConversionImporterInterface` (optional, wenn Partnerzugriff existiert)

Konkrete Adapter nur für Partner umsetzen, deren aktuelle offizielle Integrationsweise verifiziert ist.

Unterstütze klar getrennte Modi:

1. **Template/Parameter-Link:** Ziel-URL plus dokumentierte Partnerparameter und Publisher-ID.
2. **Deeplink-Generator:** Netzwerk-/Partner-API oder offizielles Deeplink-Tool.
3. **Feed/API:** Import von Angeboten aus einer offiziellen API oder einem erlaubten Feed.
4. **Manueller Fallback:** Betreiber kann einen bereits vom Partner erzeugten Affiliate-Link hinterlegen, falls kein automatisierter Builder verfügbar ist.

Die Linkgenerierung muss deterministisch, testbar und idempotent sein. Sie darf Trackingparameter nicht doppelt anhängen und vorhandene Query-Parameter/Fragmente nicht beschädigen.

### Link-Erzeugung

Eine Eingabe wie:

- Ziel-URL: `https://partner.example/hotel/123`
- Partner: konfigurierte Partnerintegration
- optionale Sub-ID: `yourtrip_trip_456`

muss – entsprechend dem verifizierten Partnermodell – einen Affiliate-Link erzeugen. Das Beispiel ist nur illustrativ; keine Beispiel-Domain oder Parameter produktiv übernehmen.

Speichere getrennt:

- kanonische Ziel-URL;
- generierte Affiliate-URL;
- Linktyp/Builder-Version;
- zugehörigen Partner und Angebot;
- optionale Kampagnen-/Sub-ID;
- Erstellungs- und Prüfzeitpunkt.

## 13. Geheimnisse und Konfiguration

- API-Keys, Secrets und private Tokens niemals im Klartext in normalen Entity-Spalten, Logs, Twig, JSON-Responses oder Exception-Meldungen speichern.
- Verwende Symfony Secrets oder einen geeigneten verschlüsselten Secret-Store mit dokumentiertem Schlüsselmanagement. Für pro Partner dynamisch pflegbare Credentials ist eine anwendungsseitige Verschlüsselung mit Schlüssel außerhalb der Datenbank zu implementieren.
- Schlüsselrotation und Ausfall bei fehlendem Schlüssel dokumentieren.
- Zugangsdaten nur einmal oder maskiert anzeigen.
- Admin-Zugriff mit Rollen-/Voter-Prüfung absichern.
- Keine Zugangsdaten im Frontend-JavaScript.
- API-Aufrufe mit Timeout, Retry-Strategie, Rate Limit und nachvollziehbarem Audit-Log.

## 14. Angebotserstellung und Zuordnung

Ein Affiliate-Angebot muss mindestens sinnvoll zugeordnet werden können zu:

- Destination;
- Place/Sehenswürdigkeit oder Aktivität;
- Kategorie (Unterkunft, Flug, Bahn, Mietwagen, Transfer, Tour/Aktivität, Versicherung etc.);
- Reisezeitraum bzw. optional Saison;
- Sprache/Markt;
- optionalen Tags.

Implementiere:

- manuelle Erstellung und Bearbeitung im Admin;
- automatische Linkgenerierung beim Speichern einer gültigen Ziel-URL;
- optionale Angebotsimporte aus freigegebenen Partnerfeeds/APIs;
- Dublettenprüfung;
- Validierung auf HTTPS und erlaubte Hosts;
- Link-Health-Check mit vorsichtiger Frequenz und ohne aggressive Crawling-Last;
- Aktiv-/Pausiert-Status und Ablaufdatum;
- klare Kennzeichnung als Affiliate-/Werbeangebot.

Die KI darf Angebote vorschlagen oder zuordnen, aber keine Partnerlinks, Preise oder Verfügbarkeiten erfinden. Veröffentlichung erfordert validierte Daten und – bei neuen Partnern – Freigabe durch den Betreiber.

## 15. Redirect-Sicherheit und Tracking

Erhalte die bestehende Host-Allowlist und erweitere sie sicher:

- ausschließlich HTTPS;
- normalisierte Hosts und IDN-Behandlung;
- keine Wildcard-Hosts ohne explizite, geprüfte Regel;
- Schutz vor Open Redirects, SSRF, CRLF und manipulierten URLs;
- keine Weiterleitung auf nicht freigegebene Hosts;
- ungültige oder pausierte Angebote liefern eine saubere 404/410-Seite;
- Klicktracking datensparsam und DSGVO-konform gestalten;
- Bots/Dubletten nur mit verhältnismäßigen, dokumentierten Regeln behandeln;
- keine personenbezogenen Daten in Sub-IDs einbauen;
- Consent-Anforderungen vor nicht notwendigen Tracking-Technologien beachten.

Wenn ein Partner Sub-ID-Tracking unterstützt, verwende nur pseudonyme, nicht personenbezogene IDs. Erkläre in der Dokumentation, welche Daten an den Partner übermittelt werden.

## 16. Conversion- und Provisionsdaten

- Klicks sind nicht gleich Conversions oder Umsatz.
- Conversion-Import nur implementieren, wenn ein offizieller API-/Report-/Postback-Zugriff besteht und die Nutzungsbedingungen es erlauben.
- Keine Provisionen aus Klicks schätzen oder als tatsächlichen Umsatz anzeigen.
- Importierte Transaktionen mit externer Transaktions-ID idempotent speichern.
- Status wie pending, approved, rejected, paid abbilden, sofern die Quelle diese liefert.
- Reporting nach Partner, Angebot, Destination, Zeitraum und Kampagne.
- Partnerabrechnung und YourTrip-internes Reporting klar unterscheiden.

## 17. Admin-Oberfläche

Implementiere mindestens:

- Partnerübersicht;
- Partner-Onboarding-Assistent;
- Partnerdetail mit Status, Registrierungslink, Checkliste und Konfiguration;
- sichere Credential-Eingabe;
- Verbindung testen;
- Testlink erzeugen und öffnen;
- Partner aktivieren/deaktivieren;
- Angebotsverwaltung mit Ziel-URL und generiertem Link;
- Filter nach Partner, Kategorie, Destination und Status;
- Klick-/Conversion-Berichte;
- Audit-Log der relevanten Status- und Konfigurationsänderungen.

Die UI muss anzeigen, ob ein Link automatisch generiert, manuell hinterlegt oder nicht verfügbar ist.

---

# Teil C – Konkrete Partner-Implementierung

## 18. Partnerkatalog und Priorisierung

Verwende `docs/AFFILIATE_PARTNERS.md` als verbindliche fachliche Grundlage. Lege zunächst einen Partnerkatalog mit folgenden Integrationskandidaten an:

1. **Travelpayouts** – bevorzugter Aggregator für einen frühen breiten Reiseproduktumfang (Flüge, Hotels, Transfers, Mietwagen und weitere verfügbare Marken/Programme). Jedes enthaltene Markenprogramm hat eigene Bedingungen und Werkzeuge.
2. **Booking.com** – Unterkunftsschwerpunkt; Registrierung laut offizieller Seite über unterstützte Affiliate-Netzwerke, unter anderem Awin oder CJ je nach Markt/Verfügbarkeit.
3. **GetYourGuide** – Touren und Aktivitäten; aktuelle Anmeldung, Netzwerk und Linkwerkzeuge anhand offizieller Partnerunterlagen prüfen, bevor Adapter implementiert werden.
4. **Expedia Group Travel Creator** – Unterkunft, Flug, Mietwagen und Aktivitäten; Creator Hub/Link Builder gemäß aktueller offizieller Dokumentation prüfen.
5. **Lufthansa** – Flüge; offizielle Affiliate-Seite nennt Awin, CJ und Tradedoubler als Netzwerke.
6. **Auto Europe** – Mietwagen; offizielles Affiliate-Angebot und bereitgestellte Buchungstools prüfen.
7. **World Nomads** – Reiseversicherung; Anmeldung über CJ laut offizieller Seite.
8. **AXA Schengen** – Reiseversicherung; Anmeldung über Tradedoubler laut offizieller Seite.

Nicht alle Kandidaten müssen im ersten Release vollständig integriert sein. Priorisiere Travelpayouts plus einen Unterkunftspartner und einen Aktivitätspartner. Die tatsächliche Aufnahme und Freigabe kann vom Publisher-Profil, Website-Inhalten, Traffic und Markt abhängen.

Für jeden Kandidaten dokumentiere:

- offizielle Registrierungsseite;
- Netzwerk oder Direktprogramm;
- benötigte IDs und Zugangsdaten;
- verfügbaren Linktyp (Textlink, Deeplink, API, Feed, Widget, manuell);
- offizielle technische Dokumentation;
- Daten-/Trackinghinweise;
- Integrationsstatus im YourTrip-Code;
- letzte Verifikation der Angaben.

## 19. Kein Scraping und keine unerlaubte Automatisierung

- Keine Partnerportale scrapen, um Trackinglinks oder Zugangsdaten zu extrahieren.
- Keine automatisierte Anmeldung, Vertragsannahme oder Umgehung von Freigaben.
- Keine nicht dokumentierten Endpunkte verwenden.
- Keine API-/Feed-Nutzung ohne Berechtigung.
- Wenn ein Partner nur manuelle Links erlaubt, muss YourTrip den Link sicher speichern und in den bestehenden Redirect-/Trackingprozess integrieren.

---

# Teil D – Tests, Migrationen und Dokumentation

## 20. Erforderliche Tests

### Affiliate Unit Tests

- URL-Builder mit und ohne bestehende Query-Parameter;
- korrekte Publisher-/Tracking-ID;
- Sub-ID-Generierung ohne personenbezogene Daten;
- keine doppelten Trackingparameter;
- Host-Allowlist und HTTPS;
- ungültige, manipulierte und nicht erlaubte URLs;
- deaktivierter Partner und deaktiviertes Angebot;
- Credential-Maskierung und Verschlüsselung;
- Statusübergänge;
- Idempotenz bei Feed-/Conversion-Importen.

### Functional Tests

- Admin kann Partner anlegen und Onboarding starten;
- Partner kann nicht vor Freigabe aktiviert werden;
- gültige Credentials werden gespeichert und nicht im Klartext zurückgegeben;
- Verbindungstest zeigt nachvollziehbaren Status;
- Link wird automatisch generiert;
- Testlink wird über `/out/affiliate/{id}` sicher weitergeleitet;
- Klick wird protokolliert;
- ungültige Partnerlinks werden nicht weitergeleitet;
- nicht berechtigte Benutzer können keine Partnerkonfiguration ändern.

### E2E Tests

- Partner-Onboarding bis Testlink;
- Angebot an Destination/Place zuordnen;
- Angebot im Reiseplan sichtbar und korrekt gekennzeichnet;
- Klick führt zum Partner mit gültigem Tracking;
- pausierter Partner wird nicht beworben.

Nutze HTTP-Mocks/Fixtures für externe Partner. Tests dürfen niemals echte Partnerbuchungen auslösen oder produktive API-Credentials benötigen.

## 21. Migration und Rückwärtskompatibilität

- Erzeuge Doctrine-Migrationen für alle neuen Felder/Entities.
- Bestehende `AffiliatePartner`, `AffiliateOffer` und `AffiliateClick`-Daten müssen erhalten bleiben.
- Migriere vorhandene `targetUrl`-Werte nachvollziehbar.
- Alte Angebote ohne Builder-Konfiguration erhalten einen expliziten Modus `manual`, bis sie geprüft wurden.
- Migration gegen leere und bestehende Datenbank testen.
- Keine destruktive Migration ohne Backup-/Rollback-Plan.

## 22. Dokumentation aktualisieren

Aktualisiere:

- `docs/AFFILIATE_PARTNERS.md` – Partneranmeldung und technische Anbindung;
- `ARCHITECTURE.md` – Affiliate-Architektur und Adapter;
- `DATABASE.md` – neue Tabellen/Felder/Beziehungen;
- `README.md` – lokale Einrichtung und Produktionsbetrieb;
- `SECURITY.md` – Credential-Handling und Redirect-Sicherheit;
- `feature-status.md` und `ROADMAP.md` – tatsächlicher Status.

Die Affiliate-Dokumentation muss für jeden Partner die Schritte enthalten, die ein Betreiber manuell erledigen muss, und danach exakt erklären, welche Werte in YourTrip einzutragen sind.

## 23. Abschlussbericht

Gib nach Umsetzung einen präzisen Bericht aus:

1. Welche Release-Lücken wurden geschlossen?
2. Welche Dateien wurden geändert/neu angelegt?
3. Welche Migrationen wurden erstellt und getestet?
4. Welche Affiliate-Partneradapter sind tatsächlich implementiert?
5. Welche Partner sind nur dokumentiert, aber noch nicht technisch integriert?
6. Welche manuellen Anmeldungen/Freigaben/Zugangsdaten fehlen noch?
7. Welche Tests wurden ausgeführt und mit welchem Ergebnis?
8. Welche Tests konnten nicht ausgeführt werden und warum?
9. Welche bekannten Risiken oder Release-Blocker bleiben?
10. Klare Release-Empfehlung: `GO`, `GO mit Einschränkungen` oder `NO-GO`.

**Wichtig:** Behaupte niemals, ein Partner sei live, eine API-Verbindung funktioniere oder eine Provision werde getrackt, solange dies nicht mit einem Test oder einer echten Partnerfreigabe belegt ist.
