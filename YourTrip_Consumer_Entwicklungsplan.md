# YourTrip Consumer – Produkt- und Entwicklungsplan

**Projekt:** your-trip.eu  
**Produktphase:** Consumer-Plattform (B2C)  
**Geschäftsmodell:** Hybrid, zunächst Affiliate-basiert  
**Zielmarkt:** Europa  
**Produktziel:** Aufbau eines skalierbaren Startups  
**Technologie-Stack:** Symfony, Symfony AI, Twig, Tailwind CSS, Stimulus JS

---

## 1. Produktvision

**YourTrip Consumer** ist eine Plattform für Reisende, die individuelle Reisen entdecken, planen, organisieren und erleben möchten.

Die Plattform verbindet drei Kernbereiche:

1. **Reiseinspiration:** Reiseziele, Orte, Aktivitäten und redaktionell kuratierte Inhalte entdecken.
2. **KI-gestützte Reiseplanung:** Aus individuellen Wünschen einen nachvollziehbaren, realistischen Reiseplan erstellen.
3. **Reiseorganisation:** Reisen speichern, bearbeiten, unterwegs nutzen und passende Angebote externer Partner aufrufen.

YourTrip verkauft in Phase 1 keine eigenen Reisen und wickelt keine Reisebuchungen selbst ab. Die Monetarisierung erfolgt zunächst über gekennzeichnete Affiliate-Links zu externen Anbietern.

### 1.1 Zielgruppe

- Einzelpersonen, Paare, Familien und kleine Reisegruppen
- Reisende, die individuelle statt standardisierte Reisevorschläge bevorzugen
- Nutzer, die mehrere Informationsquellen nicht selbst zusammenführen möchten
- Nutzer, die Reiseplanung und Reiseunterlagen an einem Ort verwalten wollen
- Europäische Reisende mit unterschiedlichen Sprachen, Währungen und Ausgangsorten

### 1.2 Produktprinzipien

- **Realistische Planung vor beeindruckender KI-Demo:** Fahrtzeiten, Öffnungszeiten, Entfernungen und Budgets müssen plausibel sein.
- **Transparenz:** Unsichere oder nicht verifizierte Angaben werden kenntlich gemacht.
- **Nutzerkontrolle:** Die KI schlägt Änderungen vor, überschreibt aber keine bestätigten Reisepläne ohne Zustimmung.
- **Progressive Registrierung:** Nutzer dürfen eine erste Reise planen, bevor sie ein Konto anlegen müssen.
- **Mobile first:** Die Reiseplanung muss auf dem Smartphone genauso sinnvoll nutzbar sein wie am Desktop.
- **Affiliate-Transparenz:** Kommerzielle Links werden klar als solche gekennzeichnet.
- **Modularer Aufbau:** Neue Anbieter, Länder, Sprachen und spätere B2B-Funktionen sollen ergänzt werden können, ohne den Kern neu zu bauen.

---

## 2. Geschäftsmodell und Produktumfang

### 2.1 Phase 1: B2C Consumer

In der ersten Produktphase wird ausschließlich die Consumer-Plattform entwickelt.

Einnahmequellen:

- Affiliate-Provisionen für vermittelte Unterkünfte
- Affiliate-Provisionen für Aktivitäten und Erlebnisse
- Affiliate-Provisionen für Mietwagen und Mobilität
- Affiliate-Provisionen für Touren, Tickets und weitere Reiseprodukte
- Später gegebenenfalls gesponserte, klar gekennzeichnete Platzierungen

Die Plattform muss Affiliate-Partner nicht bereits zum Entwicklungsbeginn vollständig integrieren. Die technische Grundlage für Partner, Angebote, Tracking und Weiterleitungen wird jedoch früh sauber angelegt.

### 2.2 Phase 2: mögliche Erweiterungen

Erst wenn das Consumer-Produkt live ist und belastbare Nutzungsdaten vorliegen, werden mögliche B2B-Angebote bewertet. Denkbar sind später beispielsweise Destination-Management, Partner-Dashboards, touristische Anbieterprofile oder APIs.

Diese Funktionen gehören ausdrücklich **nicht** zum ersten Release.

### 2.3 Nicht-Ziele für Release 1

- B2B-Plattform und White-Label-Angebote
- Eigene Buchungs- oder Zahlungsabwicklung für Reisen
- Hotel- oder Unterkunftsverwaltung
- Native iOS- und Android-Apps
- Soziales Netzwerk oder Community-Funktionen
- KI-Buchungen ohne Nutzerbestätigung
- Komplexes Enterprise-Multi-Agent-System
- Eigene Preis- oder Verfügbarkeitsgarantien
- Vollständige Reiseveranstalter-Funktionalität

---

## 3. Produktpositionierung und Nutzererlebnis

### 3.1 Positionierung

YourTrip soll sich wie eine Kombination aus hochwertigem Travel Magazine, Reiseplaner und persönlichem Reiseassistent anfühlen.

Die Plattform darf nicht wie ein generischer Chatbot mit einer Suchmaske wirken. Der Nutzer soll Reiseziele visuell entdecken, konkrete Orte vergleichen und anschließend einen strukturierten Reiseplan erhalten.

Möglicher Claim:

> **Your journey. Your way.**

### 3.2 Designrichtung

Visuelle Leitlinie:

- Hochwertig, ruhig, inspirierend und vertrauenswürdig
- Große, hochwertige Reisefotografien
- Klare Typografie und großzügige Abstände
- Karten, Timeline-Ansichten und kompakte Informationskarten
- Dezente Animationen statt überladener Effekte
- Mobile-first und barrierearm

Vorgeschlagene Farbpalette:

| Verwendung | Farbe | Hex |
|---|---|---|
| Primärfarbe | Deep Ocean | `#173B4A` |
| Sekundärfläche | Sage | `#DCE9E4` |
| Akzent | Sand | `#E7B66B` |
| Hintergrund | Warm White | `#F5F4F0` |
| Text | Charcoal | `#242B30` |

Typografie: Inter oder Manrope. Die endgültige Auswahl wird im Designsystem festgelegt.

### 3.3 UX-Grundsätze

- Jede Seite hat einen klaren primären Call-to-Action.
- Reiseinformationen werden strukturiert und scannbar dargestellt.
- Karten und Listen ergänzen sich, statt miteinander zu konkurrieren.
- Der Nutzer kann den KI-Vorschlag nachvollziehen und einzelne Elemente bearbeiten.
- Ladezustände zeigen reale Verarbeitungsschritte und keine künstlich animierten Prozentwerte.
- Fehlerzustände erklären, was passiert ist und wie der Nutzer fortfahren kann.

---

## 4. Informationsarchitektur und Sitemap

Vorgeschlagene Routen:

| Route | Zweck |
|---|---|
| `/` | Landingpage und Einstieg |
| `/destinations` | Übersicht aller Reiseziele |
| `/destinations/{slug}` | Destination-Detailseite |
| `/discover` | Inspiration und kuratierte Entdeckungen |
| `/places/{slug}` | Detailseite eines Ortes oder einer Aktivität |
| `/plan/new` | Neuer Reiseplanungs-Wizard |
| `/plan/{sessionId}` | Anonyme oder eingeloggte Planungssitzung |
| `/trips` | Persönliches Reise-Dashboard |
| `/trips/{id}` | Reiseübersicht |
| `/trips/{id}/itinerary` | Tagesplanung und Timeline |
| `/trips/{id}/map` | Kartenansicht |
| `/trips/{id}/budget` | Budgetübersicht |
| `/favorites` | Gespeicherte Orte und Ideen |
| `/account` | Profil und Einstellungen |
| `/login` | Anmeldung |
| `/register` | Registrierung |
| `/out/affiliate/{id}` | Kontrollierte Affiliate-Weiterleitung |
| `/legal` | Rechtliche Informationen |
| `/admin` | Administrationsbereich |

Routen und URL-Struktur sind Vorschläge. Vor der Implementierung werden sie mit den tatsächlichen Ressourcen und SEO-Anforderungen abgeglichen.

---

## 5. Kernfunktionen und Seitenkonzept

### 5.1 Landingpage

Die Landingpage soll innerhalb weniger Sekunden vermitteln, was YourTrip leistet.

Aufbau:

1. **Hero-Bereich**
   - Großes, emotionales Reisemotiv
   - Claim „Your journey. Your way.“
   - Kurze Erklärung des Produktnutzens
   - Primäre Planungsleiste: Reiseziel, Zeitraum und Reisende
   - Alternative: „Überrasche mich“ beziehungsweise Inspiration entdecken

2. **Beliebte Reiseziele**
   - Visuelle Destination-Karten
   - Saisonale oder thematische Empfehlungen
   - Direkter Einstieg in die Destination-Seite

3. **KI-Reiseplanung**
   - Kurze Demonstration eines beispielhaften Reiseplans
   - Erklärung, wie persönliche Wünsche berücksichtigt werden
   - CTA „Meine Reise planen“

4. **Reiseinspiration**
   - Themen wie Strand, Natur, Kultur, Kulinarik, Abenteuer und Städtereisen

5. **So funktioniert YourTrip**
   - Wünsche angeben
   - Vorschlag erhalten
   - Reise anpassen und speichern

6. **Footer**
   - Über YourTrip
   - Kontakt
   - Datenschutz
   - Impressum
   - Affiliate-Hinweis
   - Sprache und gegebenenfalls Währung

### 5.2 Destination-Seite

Jede Destination erhält eine strukturierte, redaktionell und datenbasiert gepflegte Detailseite.

Inhalte:

- Titelbild und Kurzbeschreibung
- Überblick und Charakter des Reiseziels
- Beste Reisezeit und saisonale Hinweise
- Empfohlene Aufenthaltsdauer
- Highlights und Sehenswürdigkeiten
- Aktivitäten und Erlebnisse
- Restaurants und lokale Besonderheiten, sofern Datenqualität und Quellen dies erlauben
- Karte mit relevanten Orten
- Ähnliche Reiseziele
- CTA zur individuellen Reiseplanung

Wichtig: Keine austauschbaren KI-SEO-Texte ohne Informationswert. Inhalte müssen einen konkreten Nutzen bieten und auf nachvollziehbaren Daten oder redaktioneller Prüfung beruhen.

### 5.3 Place-Detailseite

Ein Place kann beispielsweise eine Sehenswürdigkeit, Aktivität, ein Restaurant, ein Aussichtspunkt oder ein Strand sein.

Mögliche Felder:

- Name und Kategorie
- Beschreibung
- Adresse und Geokoordinaten
- Bilder und Bildrechte/Quellen
- Öffnungszeiten, sofern verlässlich verfügbar
- Eintrittspreis oder Preisindikator, sofern verlässlich verfügbar
- Dauer des Besuchs als Schätzung
- Barrierefreiheit, sofern bekannt
- Website und externe Informationsquellen
- Zugehörige Destination
- Nutzerfavoriten
- Aufnahme in eine Reise

Unbestätigte Daten dürfen nicht als gesicherte Tatsachen dargestellt werden.

### 5.4 Reiseplanungs-Wizard

Der Wizard führt den Nutzer in fünf Schritten durch die Reiseplanung.

**Schritt 1: Reiseziel**
- Konkretes Ziel
- Region oder Land
- Mehrere Ziele beziehungsweise Rundreise
- Noch offen / Inspiration gewünscht

**Schritt 2: Zeitraum**
- Start- und Enddatum
- Flexible Daten
- Alternativ gewünschte Reisedauer

**Schritt 3: Reisende**
- Anzahl Erwachsene
- Anzahl Kinder und gegebenenfalls Altersgruppen
- Besondere Anforderungen, sofern relevant

**Schritt 4: Interessen und Reisestil**
- Strand
- Natur
- Kultur
- Kulinarik
- Abenteuer
- Wellness
- Shopping
- Nachtleben
- Familie
- Geschichte
- Freitext für individuelle Wünsche

**Schritt 5: Budget und Mobilität**
- Gesamtbudget oder Budget pro Person
- Budgetkategorie
- Anreise und Fortbewegung
- Mietwagen, öffentlicher Verkehr, Fahrrad oder zu Fuß
- Unterkunftspräferenzen als Planungspräferenz, nicht als Buchung

Der Wizard muss Eingaben validieren, Zwischenschritte erhalten und dem Nutzer erlauben, vorherige Angaben zu korrigieren.

### 5.5 KI-Generierungsansicht

Während der Erstellung wird der tatsächliche Status der Verarbeitung angezeigt.

Mögliche Statusschritte:

1. Reisepräferenzen werden ausgewertet.
2. Reiseziel und relevante Orte werden recherchiert.
3. Aktivitäten und Tagesabläufe werden zusammengestellt.
4. Entfernungen und Reisezeiten werden geprüft.
5. Budget und Alternativen werden berechnet.
6. Reiseentwurf wird validiert.

Keine erfundenen Prozentwerte oder künstlichen Fortschrittsanzeigen. Der Status muss aus dem tatsächlichen Backend-Prozess stammen.

Bei Fehlern muss die Planung wiederaufgenommen oder kontrolliert neu gestartet werden können.

### 5.6 My Trips Dashboard

Das persönliche Dashboard zeigt:

- Nächste Reise mit Zeitraum und Countdown
- Aktive Reiseentwürfe
- Geplante und bevorstehende Reisen
- Vergangene Reisen
- Favoriten und gespeicherte Ideen
- Status der Reiseplanung
- Schnellzugriff auf Reiseplan und Karte

### 5.7 Reise-Detailseite und Itinerary

Desktop-Aufteilung:

1. **Linke Navigation:** Reiseübersicht und einzelne Tage
2. **Mittlerer Bereich:** Tages-Timeline mit Aktivitäten
3. **Rechter Bereich:** Karte mit synchronisierten Orten

Mobile Darstellung:

- Tabs für Übersicht, Tagesplan, Karte und Budget
- Timeline als vertikale Liste
- Gut erreichbare Aktionen
- Offline-freundliche Darstellung wichtiger gespeicherter Informationen als spätere Erweiterung

Funktionen:

- Aktivitäten hinzufügen, entfernen und verschieben
- Reihenfolge innerhalb eines Tages ändern
- Tagesplan neu generieren lassen
- Einzelne Aktivität durch Alternative ersetzen
- Karte und Timeline synchronisieren
- Budget anzeigen
- Favoriten übernehmen
- Externe Angebote aufrufen
- Änderungen vor dem Speichern prüfen

### 5.8 Travel Companion

Der Travel Companion ist ein kontextbezogener KI-Assistent für eine bereits geplante Reise.

Beispiele:

- „Was können wir heute bei Regen machen?“
- „Welche Sehenswürdigkeiten liegen in der Nähe?“
- „Kannst du den Nachmittag entspannter planen?“
- „Welche Alternative gibt es zu diesem Programmpunkt?“

Der Assistent erhält nur den für die Anfrage notwendigen Reisekontext. Änderungen am gespeicherten Reiseplan werden zunächst als Vorschlag dargestellt und erst nach Zustimmung übernommen.

---

## 6. Zentrale Nutzer-Workflows

### 6.1 Discovery-Workflow

1. Nutzer öffnet die Landingpage.
2. Nutzer entdeckt eine Destination oder ein Thema.
3. Nutzer öffnet eine Destination-Seite.
4. Nutzer betrachtet Orte und Aktivitäten.
5. Nutzer startet die Reiseplanung.
6. Relevante Destination- und Place-Daten werden in den Planungsprozess übernommen.

### 6.2 Reiseplanung ohne Registrierung

1. Nutzer startet den Wizard.
2. Eingaben werden als Planungssitzung gespeichert.
3. Backend erstellt einen `TripPlanningRequest`.
4. KI-Workflow erzeugt einen validierten `TripDraft`.
5. Nutzer erhält eine Vorschau.
6. Nutzer kann den Entwurf bearbeiten.
7. Zum dauerhaften Speichern wird eine Registrierung oder Anmeldung angeboten.
8. Nach erfolgreicher Anmeldung wird der Entwurf dem Nutzerkonto zugeordnet.

Anonyme Sitzungen müssen zeitlich begrenzt und datenschutzkonform behandelt werden.

### 6.3 KI-Reiseerstellung

Vorgesehener Ablauf:

1. `TripPlanningRequest` validieren.
2. Kontext und Nutzerpräferenzen laden.
3. Recherchedaten für Destination und Places beschaffen.
4. Tagesstruktur und Aktivitäten vorschlagen.
5. Routen und Reisezeiten prüfen.
6. Budgetindikatoren berechnen.
7. Qualitätsregeln ausführen.
8. `TripDraft` erzeugen.
9. Entwurf dem Nutzer anzeigen.
10. Erst nach Bestätigung als gespeicherte Reise persistieren.

Die KI darf keine Verfügbarkeiten, Preise oder Öffnungszeiten erfinden. Daten mit fehlender Verifikation müssen als Schätzung oder ungeprüfte Information markiert werden.

### 6.4 Änderungs-Workflow

1. Nutzer formuliert einen Änderungswunsch.
2. Aktueller Reiseplan und relevanter Kontext werden geladen.
3. Alternative wird recherchiert oder berechnet.
4. Auswirkungen auf Zeitplan, Route und Budget werden geprüft.
5. Änderung wird als Diff beziehungsweise nachvollziehbarer Vorschlag dargestellt.
6. Nutzer bestätigt oder verwirft den Vorschlag.
7. Erst nach Bestätigung wird der Reiseplan aktualisiert.

Bestätigte Inhalte dürfen niemals still überschrieben werden.

### 6.5 Affiliate-Workflow

1. Nutzer sieht ein externes Angebot.
2. Angebot ist klar als Werbung/Affiliate-Link gekennzeichnet.
3. Nutzer klickt auf den Link.
4. Aufruf erfolgt über `/out/affiliate/{id}`.
5. Backend prüft den gespeicherten Partnerdatensatz und protokolliert das Ereignis.
6. Ziel-URL wird gegen erlaubte Partnerdomains beziehungsweise gespeicherte Ziel-URLs validiert.
7. Nutzer wird zum Partner weitergeleitet.
8. Conversions werden importiert, sofern der Partner ein entsprechendes Reporting bereitstellt.

Keine offenen Redirects zulassen. Affiliate-Links und Tracking müssen rechtlich und technisch sauber umgesetzt werden.

### 6.6 Konto- und Datenschutz-Workflow

- Registrierung und E-Mail-Verifikation
- Anmeldung und sichere Sitzung
- Profil- und Spracheinstellungen
- Einwilligungs- und Cookie-Verwaltung
- Export persönlicher Daten
- Löschanfrage und nachvollziehbare Löschprozesse
- Verwaltung gespeicherter Reisen und Favoriten

---

## 7. Technische Architektur

### 7.1 Architekturprinzip

Empfohlen wird ein **modularer Symfony-Monolith**.

Für die erste Produktphase ist eine Microservice-Architektur unnötig komplex. Ein modularer Monolith ermöglicht klare fachliche Grenzen, einfache Deployments und eine spätere Auslagerung einzelner Komponenten, falls diese tatsächlich erforderlich wird.

### 7.2 Vorgeschlagener Stack

| Bereich | Technologie | Zweck |
|---|---|---|
| Backend | Symfony 7.4 LTS | HTTP, Domain-Logik, Sicherheit |
| Sprache | PHP 8.4, sofern alle Abhängigkeiten kompatibel sind | Backend |
| Templates | Twig | Server-seitiges Rendering |
| Interaktionen | Stimulus JS | Progressive Frontend-Interaktionen |
| CSS | Tailwind CSS | Designsystem und Layout |
| Datenbank | PostgreSQL | Relationale Daten |
| Geodaten | PostGIS | Geografische Abfragen und Distanzen |
| ORM | Doctrine ORM | Persistenz |
| KI | Symfony AI Bundle | Agenten, Plattformen und Tools |
| Hintergrundjobs | Symfony Messenger | Recherche, Generierung, Importe |
| Cache | Redis | Cache und gegebenenfalls Messenger-Transport |
| Karten | MapLibre GL JS | Kartenvisualisierung |
| Tests | PHPUnit | Unit- und Integrationstests |
| Qualität | PHPStan | Statische Analyse |
| Code Style | PHP-CS-Fixer | Formatierung |
| Monitoring | GlitchTip oder vergleichbarer Dienst | Fehler- und Performance-Monitoring |
| Deployment | Docker | Reproduzierbare Laufzeitumgebung |
| CI/CD | GitHub Actions | Tests, Build und Deployment |

**Versionshinweis:** Die konkreten Patchversionen und Paketkompatibilitäten müssen unmittelbar vor Projektstart anhand der offiziellen Dokumentation, Packagist und Security Advisories geprüft und anschließend in `composer.lock` beziehungsweise den Build-Dateien festgeschrieben werden. Symfony 7.4 ist die vorgesehene LTS-Basis. PHP 8.4 ist eine Zielversion, aber nur dann zu verwenden, wenn alle eingesetzten Pakete und die Hostingumgebung kompatibel sind.

### 7.3 Frontend-Architektur

Das Frontend bleibt serverseitig mit Twig gerendert. Stimulus ergänzt gezielt Interaktionen.

Beispiele für Stimulus-Controller:

- `trip-planner-controller`
- `date-range-controller`
- `destination-search-controller`
- `map-controller`
- `itinerary-controller`
- `sortable-activities-controller`
- `favorite-controller`
- `affiliate-tracking-controller`
- `ai-generation-status-controller`
- `modal-controller`
- `toast-controller`

Keine unnötige SPA-Architektur. Für die erste Version reichen Twig, Stimulus und klar definierte JSON-Endpunkte für interaktive Bereiche.

### 7.4 Backend-Module

Vorgeschlagene fachliche Module:

- `Identity`: Benutzer, Anmeldung, Profil
- `Destination`: Länder, Regionen, Destinationen
- `Place`: Sehenswürdigkeiten, Aktivitäten und Orte
- `Discovery`: Suche, Filter, Empfehlungen
- `Trip`: Reisen, Tage, Aktivitäten, Entwürfe
- `Planning`: Planungsanfragen und Planungsworkflow
- `AI`: Agenten, Prompts, Tools, Evaluierung
- `Affiliate`: Partner, Angebote, Klicks, Conversions
- `Media`: Bilder, Quellen und Medienmetadaten
- `Analytics`: Ereignisse und Produktmetriken
- `Administration`: Redaktion und Systemverwaltung
- `Compliance`: Einwilligungen, Datenschutz und Löschprozesse

Module sollen über definierte Services und Schnittstellen kommunizieren. Direkte Abhängigkeiten quer durch die gesamte Anwendung sind zu vermeiden.

---

## 8. KI-Architektur

### 8.1 Grundsatz

Die KI ist ein Bestandteil der Produktlogik, aber nicht die alleinige Quelle für Fakten.

Die Anwendung muss deterministische Validierung und externe Datenquellen mit KI-Ausgaben kombinieren. Ein LLM darf beispielsweise eine Tagesstruktur vorschlagen, aber die Anwendung muss anschließend Entfernungen, Zeitfenster und Datenkonsistenz prüfen.

### 8.2 Vorgeschlagene Agenten-/Service-Aufteilung

Für den Start ist ein kleiner, kontrollierter Workflow sinnvoll:

- **Trip Orchestrator:** Steuert den Planungsprozess.
- **Destination Research:** Sammelt relevante Destination- und Place-Informationen.
- **Itinerary Planner:** Erstellt Tagesabläufe und Aktivitätsvorschläge.
- **Budget Estimator:** Berechnet indikative Kosten auf Basis verfügbarer Daten.
- **Trip Validator:** Prüft Struktur, Plausibilität und Regelverletzungen.

Diese Rollen müssen nicht zwingend von Beginn an als fünf autonome Agenten implementiert werden. Sie können zunächst Services oder klar abgegrenzte Agentenaufgaben sein. Die Architektur soll Komplexität nur dann hinzufügen, wenn sie messbaren Nutzen bringt.

### 8.3 Tool-Schnittstellen

Mögliche Tools:

- `SearchDestinationTool`
- `SearchPlacesTool`
- `GetPlaceDetailsTool`
- `GetRouteEstimateTool`
- `GetWeatherForecastTool`
- `GetCurrencyRateTool`
- `EstimateTripBudgetTool`
- `ValidateItineraryTool`
- `SearchAffiliateOffersTool`

Tools müssen Eingaben validieren, Timeouts und Fehler behandeln sowie Quellen und Aktualität ihrer Daten dokumentieren.

### 8.4 KI-Ausgabeformat

KI-Ergebnisse werden nicht als beliebiger Freitext gespeichert. Sie werden in ein definiertes, versioniertes Schema überführt.

Ein `TripDraft` enthält beispielsweise:

- Titel und Zusammenfassung
- Reisedaten
- Reisende und Präferenzen
- Reisetage
- Aktivitäten je Tag
- Place-Referenzen
- Zeitfenster und geschätzte Dauer
- Transporthinweise
- Budgetpositionen
- Datenquellen und Verifikationsstatus
- Warnungen und offene Annahmen
- Schema- und Promptversion

Die Ausgabe wird vor dem Speichern strukturell validiert. Ungültige Ergebnisse werden repariert oder kontrolliert abgelehnt.

### 8.5 Qualitätsregeln

- Keine doppelten Aktivitäten ohne bewusste Begründung
- Keine unmöglichen oder unrealistischen Reisezeiten
- Keine widersprüchlichen Zeitfenster
- Keine Überschneidung unvereinbarer Aktivitäten
- Keine erfundenen Öffnungszeiten oder Verfügbarkeiten
- Budgetüberschreitungen transparent anzeigen
- Unsichere Daten als Schätzung markieren
- Quellen und Datenzeitpunkt nach Möglichkeit speichern
- Änderungen am bestehenden Plan als Vorschlag ausgeben

### 8.6 KI-Evaluierung

Es werden feste Testfälle mit erwarteten Qualitätskriterien aufgebaut.

Beispiele:

- Mehrere Orte an einem Tag mit unrealistischen Distanzen
- Familienreise mit Altersanforderungen
- Regenwetter und Indoor-Alternativen
- Zu kleines Budget
- Flexible Reisedaten
- Mehrere Destinationen mit langen Transferzeiten
- Fehlende oder widersprüchliche Place-Daten

Die Evaluierung sollte neben klassischen Tests auch strukturierte Qualitätsmetriken und manuelle Stichproben umfassen.

---

## 9. Datenmodell – erste fachliche Übersicht

Das konkrete relationale Schema wird vor Implementierung in `DATABASE.md` ausgearbeitet. Die folgenden Entitäten bilden den fachlichen Startpunkt.

### Identität

- `User`
- `UserProfile`
- `UserPreference`
- `ConsentRecord`

### Destination und Orte

- `Country`
- `Region`
- `Destination`
- `Place`
- `PlaceCategory`
- `PlaceMedia`
- `PlaceSource`

### Reiseplanung

- `TripPlanningSession`
- `TripPlanningRequest`
- `Trip`
- `TripDay`
- `TripActivity`
- `TripDraft`
- `TripRevision`
- `TripParticipant`
- `Favorite`

### Affiliate

- `AffiliatePartner`
- `AffiliateOffer`
- `AffiliateClick`
- `AffiliateConversion`

### KI und Betrieb

- `AIExecution`
- `AIExecutionStep`
- `AIUsageRecord`
- `AIProviderConfiguration`
- `AnalyticsEvent`
- `AuditLog`

Wichtige Modellierungsregeln:

- Geldbeträge mit Währungscode speichern, nicht als ungenaue Fließkommazahl.
- Zeitpunkte mit klarer Zeitzonenstrategie speichern.
- Geokoordinaten mit PostGIS abbilden, wo räumliche Abfragen erforderlich sind.
- Nutzerbezogene Daten konsequent über Ownership und Berechtigungen schützen.
- KI-Ausgaben und Reiseversionen nachvollziehbar versionieren.
- Quellen und Aktualität externer Daten speichern.
- Lösch- und Aufbewahrungsregeln je Datentyp definieren.

---

## 10. Hintergrundverarbeitung und Messenger

Zeitintensive Aufgaben laufen asynchron über Symfony Messenger.

Vorgeschlagene Nachrichten:

- `GenerateTripMessage`
- `ResearchDestinationMessage`
- `RefreshPlaceDataMessage`
- `ImportAffiliateOffersMessage`
- `ValidateAffiliateLinksMessage`
- `GenerateDestinationContentMessage`
- `ExportTripMessage`
- `SendWelcomeEmailMessage`
- `TrackAnalyticsEventMessage`

Anforderungen:

- Getrennte Queues für zeitkritische und aufwendige Aufgaben
- Begrenzte Wiederholungsversuche mit Backoff
- Fehlerhafte Nachrichten in einer Failed-Queue
- Idempotente Handler, damit Wiederholungen keine doppelten Daten erzeugen
- Korrelation über eine Execution-ID
- Protokollierung von Dauer, Status und Fehlerursache
- Keine sensiblen personenbezogenen Daten in Logs

Für den ersten Release kann der Frontend-Status über einen geschützten Status-Endpunkt und Stimulus-Polling aktualisiert werden. Server-Sent Events können später ergänzt werden, falls die Nutzererfahrung davon profitiert.

---

## 11. Suche, Karten und externe Daten

### 11.1 Suche

Die Suche sollte schrittweise aufgebaut werden:

1. PostgreSQL-Suche für Destinationen und gespeicherte Places
2. Filter nach Kategorie, Region und Interessen
3. Geografische Suche mit PostGIS
4. Externe Recherche nur dort, wo lokale Daten nicht ausreichen

### 11.2 Karten

MapLibre GL JS ist eine mögliche Kartenbibliothek. Die Wahl des Karten- und Tile-Anbieters muss separat erfolgen.

Zu prüfen sind:

- Nutzungsbedingungen
- Attribution
- Rate Limits
- Kosten bei wachsender Nutzung
- Datenschutz und mögliche Datenübermittlung
- Verfügbarkeit und Qualität der europäischen Abdeckung

Die Kartenbibliothek selbst stellt nicht automatisch Kartenmaterial oder Routing bereit. Routing und Geocoding benötigen geeignete Datenanbieter beziehungsweise eigene Dienste.

### 11.3 Externe Datenquellen

Für jede externe Datenquelle werden dokumentiert:

- API und Anbieter
- Nutzungsbedingungen
- Lizenz und Weiterverwendungsrechte
- Rate Limits
- Kostenmodell
- Datenaktualität
- Verfügbarkeit und Fallback
- Speicherung und Löschfristen

Keine Datenquelle darf allein deshalb verwendet werden, weil sie technisch abrufbar ist. Nutzungsrechte müssen vor Integration geklärt werden.

---

## 12. Affiliate-System

Das Affiliate-System wird als eigenständiges Modul entwickelt.

### 12.1 Funktionen

- Partnerverwaltung
- Partner-spezifische Konfiguration
- Angebotsimport oder manuelle Angebotspflege
- Ziel-URL-Validierung
- Klicktracking
- Conversion-Import, soweit verfügbar
- Reporting nach Partner und Angebot
- Kennzeichnung kommerzieller Inhalte

### 12.2 Technische Anforderungen

- Keine offenen Redirects
- Nur freigegebene Partnerdomains
- Keine manipulierbaren Partner-IDs ohne serverseitige Prüfung
- Klickereignisse datensparsam speichern
- Doppelte Ereignisse und Bot-Traffic berücksichtigen
- Affiliate-Links klar kennzeichnen
- Datenschutz- und Cookie-Anforderungen je Tracking-Technik prüfen

### 12.3 Kennzahlen

- Affiliate-Klickrate
- Klicks je Destination
- Klicks je Angebotskategorie
- Conversion Rate, falls Partnerdaten verfügbar sind
- Umsatz beziehungsweise Provision
- Umsatz je aktivem Nutzer
- Anteil der Reisen mit mindestens einem Affiliate-Klick

---

## 13. Sicherheit, Datenschutz und Recht

YourTrip richtet sich an europäische Nutzer. Datenschutz und Verbraucherschutz müssen deshalb von Beginn an Teil der Architektur sein.

Zu prüfen und umzusetzen:

- DSGVO-konforme Rechtsgrundlagen und Datenschutzhinweise
- Cookie- und Tracking-Einwilligungen, soweit erforderlich
- Impressum und Kontaktangaben
- Affiliate-Kennzeichnung und Transparenz
- Sichere Authentifizierung und Passwortspeicherung
- CSRF-Schutz und sichere Session-Konfiguration
- Rate Limiting für Login, Suche und KI-Endpunkte
- Validierung sämtlicher Nutzereingaben
- Zugriffskontrolle auf Reisen und persönliche Daten
- Schutz gegen offene Redirects und SSRF
- Sichere Speicherung von API-Schlüsseln
- Datenexport und Löschkonzept
- Backups und Wiederherstellungstests
- Protokollierung ohne unnötige personenbezogene Daten

Rechtliche Texte müssen vor Veröffentlichung fachkundig geprüft werden. Diese Spezifikation ersetzt keine Rechtsberatung.

---

## 14. Administration und Redaktion

Der Administrationsbereich soll den Betrieb ermöglichen, ohne dass jede Änderung über Datenbankzugriffe erfolgen muss.

Mögliche Funktionen:

- Destinationen verwalten
- Places verwalten
- Kategorien und Tags verwalten
- Bilder und Quellen pflegen
- Inhalte veröffentlichen und deaktivieren
- Affiliate-Partner und Angebote verwalten
- KI-Ausführungen und Fehler einsehen
- Nutzer- und Supportanfragen verwalten
- Produktmetriken einsehen

Redaktionelle Inhalte müssen einen Veröffentlichungsstatus und eine nachvollziehbare Änderungshistorie besitzen.

---

## 15. Analytics und Produktmetriken

Analytics sollen Produktentscheidungen ermöglichen und nicht möglichst viele personenbezogene Daten sammeln.

Wichtige Kennzahlen:

- Besucher und Einstiegsseiten
- Start des Reiseplaners
- Abschlussrate des Wizards
- Erfolgreich generierte Reiseentwürfe
- Anteil der Entwürfe, die gespeichert werden
- Wiederkehrende Nutzer
- Anzahl aktiver Reisen
- Nutzung des Travel Companion
- Affiliate-Klickrate
- Fehlerquote und Dauer der KI-Generierung
- Kosten pro KI-Planung
- Kosten pro aktivem Nutzer

Besonders wichtig ist die Wirtschaftlichkeit der KI: Kosten je erfolgreichem Reiseentwurf müssen messbar sein.

---

## 16. Test- und Qualitätsstrategie

### 16.1 Testebenen

- Unit-Tests für Domain-Logik
- Integrationstests für Repositories, Services und externe Adapter
- Funktionstests für HTTP-Endpunkte
- Berechtigungstests für Nutzer- und Reisezugriffe
- End-to-End-Tests für die wichtigsten Nutzerabläufe
- KI-Evaluation für Reisequalität und Regelkonformität

### 16.2 Qualitätsziele

- Mindestens 80 % Testabdeckung für zentrale Domain-Logik als Zielwert
- PHPStan Level 8 als angestrebtes Qualitätsniveau
- Keine bekannten kritischen Sicherheitslücken vor Release
- Kernworkflows durch E2E-Tests abgesichert
- Keine ungeschützten Nutzer- oder Admin-Routen
- Wiederherstellung von Backups regelmäßig getestet

Coverage allein ist kein Qualitätsnachweis. Kritische Geschäftsregeln und Fehlerpfade müssen gezielt getestet werden.

### 16.3 Kritische E2E-Workflows

1. Anonymer Nutzer erstellt einen Reiseentwurf.
2. Nutzer registriert sich und speichert den Entwurf.
3. Nutzer bearbeitet einen Reisetag.
4. Nutzer fordert eine Alternative an und bestätigt sie.
5. Nutzer öffnet die Karte und navigiert zwischen Orten.
6. Nutzer klickt einen Affiliate-Link.
7. Nutzer exportiert oder löscht seine Daten.
8. Nicht berechtigter Nutzer versucht, eine fremde Reise aufzurufen.

---

## 17. Deployment und Betrieb

Vorgeschlagene Infrastruktur:

- Docker
- Nginx
- PHP-FPM
- Symfony-Anwendung
- Symfony Messenger Worker
- PostgreSQL mit PostGIS
- Redis
- Monitoring und Fehlertracking
- Backup-Speicher außerhalb des primären Servers

### 17.1 CI/CD-Pipeline

GitHub Actions sollte mindestens folgende Schritte enthalten:

1. Composer-Abhängigkeiten installieren
2. Composer Security Audit
3. PHP-CS-Fixer prüfen
4. PHPStan ausführen
5. PHPUnit ausführen
6. Frontend-Assets bauen
7. Docker-Image bauen
8. Container- und Abhängigkeitsscans ausführen
9. Image in Registry veröffentlichen
10. Deployment ausführen
11. Datenbankmigrationen kontrolliert ausführen
12. Smoke Tests ausführen

Deployments müssen nachvollziehbar und möglichst automatisiert sein. Datenbankmigrationen benötigen einen klaren Rollback- beziehungsweise Recovery-Plan.

### 17.2 Betrieb

- Regelmäßige Datenbank-Backups
- Wiederherstellungstests
- Monitoring von Queue-Länge und fehlgeschlagenen Jobs
- Monitoring von KI-Kosten und API-Fehlern
- Fehlertracking
- Log-Rotation und Aufbewahrungsregeln
- Status- und Health-Checks
- Dokumentierter Notfall- und Wiederanlaufprozess

---

## 18. Entwicklungsphasen und Roadmap

Die folgende Planung ist eine grobe Orientierung für eine Einzelperson, die neben weiteren Verpflichtungen entwickelt. Der tatsächliche Zeitbedarf hängt von Datenquellen, Designumfang und Integrationsaufwand ab.

| Phase | Inhalt | Ergebnis |
|---|---|---|
| 0 | Fundament und Architektur | Lauffähiges Symfony-Projekt, CI, Datenbank, Docker |
| 1 | Designsystem und Layout | Responsive Grundlayouts und Komponenten |
| 2 | Benutzerverwaltung | Registrierung, Login, Profil, Berechtigungen |
| 3 | Destination und Discovery | Destinationen, Places, Suche und Detailseiten |
| 4 | KI-Grundlage | Symfony AI, Provider, Tools, Logging und Evaluierung |
| 5 | AI Trip Planner | Wizard, Request, Generierung, Validierung und Vorschau |
| 6 | Trip Management | Reisen speichern, bearbeiten, Timeline und Karte |
| 7 | Affiliate | Partner, Angebote, Redirects und Tracking |
| 8 | Travel Companion | Kontextbezogene Fragen und bestätigungspflichtige Änderungen |
| 9 | Admin und Analytics | Redaktion, Monitoring und Produktmetriken |
| 10 | Security und QA | Datenschutz, Berechtigungen, Last- und E2E-Tests |
| 11 | Beta und Release | Pilotnutzer, Fehlerkorrekturen und öffentlicher Start |

**Grobe Gesamtschätzung:** etwa 16–22 Wochen bei fokussierter Teilzeitentwicklung. Das ist eine Planungsannahme, keine Zusage. Ein enger MVP-Schnitt kann die erste nutzbare Version deutlich früher ermöglichen.

### 18.1 Priorisierung

**Priorität 1 – Discovery**
- Landingpage
- Destinationen
- Place-Detailseiten
- Suche und Filter

**Priorität 2 – AI Trip Planner**
- Wizard
- KI-Workflow
- Validierung
- Reiseentwurf

**Priorität 3 – Trip Management**
- Registrierung
- Reisen speichern
- Tagesplanung bearbeiten
- Kartenansicht

**Priorität 4 – Monetarisierung**
- Affiliate-Partner
- Angebote
- Weiterleitung
- Tracking

**Priorität 5 – Travel Companion**
- Fragen zum Reiseplan
- Alternativen
- bestätigungspflichtige Planänderungen

---

## 19. Definition of Done für Release 1

Release 1 gilt erst dann als fertig, wenn mindestens folgende Punkte erfüllt sind:

### Produkt
- Nutzer können Destinationen entdecken.
- Nutzer können Destination- und Place-Detailseiten aufrufen.
- Nutzer können ohne Registrierung eine Reise planen.
- KI erstellt einen strukturierten Reiseentwurf.
- Der Entwurf wird auf Plausibilität geprüft.
- Nutzer können den Entwurf bearbeiten.
- Nutzer können sich registrieren und Reisen speichern.
- Reiseplan und Karte sind auf Mobilgeräten nutzbar.
- Affiliate-Angebote sind klar gekennzeichnet.
- Affiliate-Weiterleitungen werden serverseitig kontrolliert.

### Technik
- CI-Pipeline ist grün.
- PHPStan-Zielniveau ist erreicht oder dokumentierte Ausnahmen sind begründet.
- Kritische Domain-Logik ist getestet.
- Kernworkflows sind durch E2E-Tests abgesichert.
- Berechtigungen verhindern den Zugriff auf fremde Reisen.
- Fehler und KI-Kosten sind nachvollziehbar.
- Backups und Wiederherstellung sind getestet.

### Recht und Betrieb
- Datenschutz- und Rechtstexte sind geprüft.
- Einwilligungs- und Tracking-Verhalten ist geklärt.
- Affiliate-Kennzeichnung ist umgesetzt.
- Monitoring und Fehlertracking sind aktiv.
- Support- und Kontaktweg ist vorhanden.

---

## 20. Technische Leitplanken für Coding-Agenten

Coding-Agenten wie EVIE oder Cline sollen nicht frei und unkontrolliert die Architektur verändern. Sie erhalten kleine, abgegrenzte Aufgaben mit klaren Akzeptanzkriterien.

Verbindliche Regeln:

1. Vor jeder größeren Änderung relevante Architektur- und Feature-Dokumente lesen.
2. Keine neuen Pakete ohne Begründung und Kompatibilitätsprüfung hinzufügen.
3. Keine Microservices einführen, solange kein konkreter Bedarf besteht.
4. Geschäftslogik nicht in Twig-Templates oder Stimulus-Controllern implementieren.
5. Controller schlank halten und Domain-Logik in Services beziehungsweise fachliche Module legen.
6. Externe APIs ausschließlich über Adapter beziehungsweise klar definierte Clients integrieren.
7. KI-Ausgaben immer strukturell validieren.
8. Keine erfundenen Daten als verifizierte Fakten speichern oder darstellen.
9. Nutzeränderungen an Reisen nur nach expliziter Bestätigung übernehmen.
10. Jede neue Funktion erhält Tests.
11. Berechtigungen und Datenschutz bei jeder Änderung berücksichtigen.
12. Änderungen an Datenbankmodellen benötigen Migrationen.
13. Vor Abschluss Tests, statische Analyse und Formatierungsprüfung ausführen.
14. Dokumentation und `feature-status.md` aktualisieren.
15. Keine bestehenden Funktionen entfernen oder grundlegend umbauen, ohne Auswirkungen und Migration zu dokumentieren.

### 20.1 Empfohlene Projektdokumente

Im Repository sollten mindestens folgende Dokumente liegen:

- `README.md` – Projektüberblick und lokale Einrichtung
- `PRD.md` – Produktanforderungen und Nutzerstories
- `ARCHITECTURE.md` – Module, Abhängigkeiten und technische Entscheidungen
- `DATABASE.md` – Entitäten, Beziehungen und Datenregeln
- `ROADMAP.md` – Phasen, Prioritäten und Release-Ziele
- `AI_ARCHITECTURE.md` – Agenten, Tools, Prompts und Evaluierung
- `SECURITY.md` – Sicherheitsanforderungen und Betriebsregeln
- `AGENT_GUIDELINES.md` – Regeln für Coding-Agenten
- `feature-status.md` – Umsetzungsstatus aller Funktionen

Jedes Feature sollte einen Status besitzen, zum Beispiel `planned`, `in_progress`, `implemented`, `tested` oder `released`.

---

## 21. Risiken und offene Entscheidungen

Vor beziehungsweise während der Umsetzung müssen folgende Punkte geklärt werden:

| Thema | Risiko / offene Frage | Vorgehen |
|---|---|---|
| Datenanbieter | Nutzungsrechte, Kosten und API-Limits | Anbieter vor Integration evaluieren |
| Routing | Routingdaten und realistische Reisezeiten | Routing-Provider und Fallback festlegen |
| Places-Daten | Qualität, Aktualität und Abdeckung | Quellenmodell und Aktualitätsstatus |
| Bilder | Urheberrecht und Lizenz | Nur zulässige Bildquellen verwenden |
| KI-Kosten | Hohe Kosten pro Reiseplanung | Token- und Kostenmonitoring, Limits |
| KI-Qualität | Unplausible oder erfundene Angaben | Validierung und feste Evaluierungssuite |
| Affiliate | Partnerzulassung und Conversion-Daten | Partnerprogramme früh prüfen |
| Datenschutz | Tracking und externe KI-/Datenanbieter | Datenflüsse und Rechtsgrundlagen dokumentieren |
| Internationalisierung | Sprachen, Währungen und Zeitzonen | Von Beginn an sauber modellieren |
| Skalierung | Lastspitzen und externe API-Limits | Messenger, Caching und Rate Limits |

---

## 22. Empfohlene nächste Umsetzungsschritte

Die Entwicklung sollte nicht sofort mit einem großen KI-Agentensystem beginnen.

Empfohlene Reihenfolge:

1. Repository und Symfony-Grundgerüst aufsetzen.
2. Architektur- und Produktdokumente verbindlich machen.
3. Datenmodell für Destination, Place und Trip definieren.
4. Designsystem und öffentliche Seiten umsetzen.
5. Erste Destination- und Place-Daten mit nachvollziehbaren Quellen integrieren.
6. Reiseplanungs-Wizard ohne KI fertigstellen.
7. KI-Workflow mit strukturiertem `TripDraft` ergänzen.
8. Deterministische Validierung und Evaluierung aufbauen.
9. Reisen speichern und bearbeiten.
10. Affiliate-Modul integrieren.
11. Beta mit einer kleinen Nutzergruppe durchführen.

**Wichtigste strategische Empfehlung:** Zuerst einen verlässlichen Reiseplaner bauen, nicht einen möglichst komplexen KI-Agenten. Der Wettbewerbsvorteil von YourTrip entsteht durch die Qualität und Nutzbarkeit der Reiseplanung, die Verlässlichkeit der Informationen und eine gute Nutzererfahrung. Die KI ist das Werkzeug, das diese Leistung ermöglicht.
