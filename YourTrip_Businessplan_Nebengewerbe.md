# YourTrip – Businessplan (Nebengewerbe-Fassung, Low Budget)

**Unternehmen / Produkt:** YourTrip
**Webprojekt:** yourtrip.eu (Bestandsdomain, seit über zehn Jahren im Besitz)
**Dokumenttyp:** Vollwertiger Businessplan für die Gründung als Nebengewerbe mit minimalem Budget
**Version:** 2.0 (Nebengewerbe-Fassung), aufbauend auf dem Gesamtkonzept und Businessplan in der Version 1.1
**Stand:** 14. Dezember 2026
**Finanzielle Leitlinie:** Fixkosten unter 20 Euro monatlich, Gesamtbudget inklusive variabler KI-Kosten unter 50 Euro monatlich
**Steuerliches Leitbild:** Kleinunternehmerregelung nach Paragraph 19 UStG
**Monetarisierung zum Start:** Premium-Abo zuerst, Affiliate-Erlöse als ergänzende Säule
**Synergien:** Betriebsumgebung, Zahlungsanbindung, Rechtstexte-System, Buchführung und Monitoring werden mit GastroOS / visiongastro.de geteilt

> **Hinweis zur Einordnung:** Alle technischen Aussagen stützen sich auf den Stand des Repositorys Jens-Smit/Your-Trip (Symfony 7.4, PHP 8.4, Doctrine, Messenger, Affiliate-Adminbereich, Health-Endpoints, Deployment per GitHub Actions). Preise, Umsätze und Konversionsraten sind Planungsannahmen und vor dem Launch mit realen Angeboten und Nutzungszahlen zu validieren.

---

# 1. Executive Summary

YourTrip ist ein KI-gestützter Reiseplaner für Europa: Nutzer entdecken Reiseziele, erhalten individualisierte Reiseentwürfe und verwalten und bearbeiten ihre Reisen. Das Produkt existiert als funktionsfähige Anwendung und wird als Nebengewerbe neben der Hauptbeschäftigung und parallel zu GastroOS betrieben.

Dieser Businessplan beschreibt den Weg zur Low-Budget-Gründung. Drei Entscheidungen tragen den Plan:

1. **Kleinunternehmerregelung (Paragraph 19 UStG):** kein Umsatzsteuerausweis, keine Voranmeldung, keine Umsatzsteuererklärung. Die Buchführung beschränkt sich auf eine Einnahmenüberschussrechnung und die jährliche Einkommensteuererklärung.
2. **Gemeinsame Infrastruktur:** YourTrip läuft als weiteres Docker-Projekt auf dem bereits bestehenden IONOS-VPS, der auch GastroOS, jenssmit.de und die Hilfeseiten hostet. Monitoring, Fehlertracking, Backups und Zahlungsanbindung (Mollie) werden wiederverwendet. Die fixen Betriebskosten von YourTrip liegen dadurch nahe null.
3. **Premium-Abo zuerst:** die Einnahmen stammen überwiegend aus einem preislich bewusst niedrig angesetzten Premium-Abo. Affiliate-Provisionen ergänzen die Erlöse, führen das Modell aber nicht an, weil sie erst mit erheblichem Traffic tragen.

Die Erkenntnisse aus der Blogpublikation auf jenssmit.de fließen als Produkt- und Positionierungsstrategie ein: die MCP-Serie (eigener MCP-Server, Schnittstellen für KI-Assistenten), die Enterprise-KI-Plattform-Serie (modularer Monolith, gekapselte Modellanbindung, Testkultur) und der Beitrag zur agentischen KI (Plattformverschiebung durch KI-Assistenten als Buchungs- und Planungskanäle). Daraus leitet YourTrip seine Differenzierung ab: ein deutschsprachiger, EU-gehosteter, DSGVO-konformer Reiseplaner mit KI aus Europa (Mistral), der als einer der ersten seiner Art über eine agentenfähige Schnittstelle (MCP-Endpunkt) verfügen soll.

Kernergebnisse der Planung:

- Einmalige Gründungs- und Startinvestition: rund 20 bis 210 Euro (Pflichtpositionen); die Domain entfällt, da yourtrip.eu bereits im Besitz ist. Inklusive eigener Markenanmeldung und aller Optionalpositionen rund 1.400 Euro.
- Laufende Fixkosten: rund 15 bis 20 Euro monatlich (Domain, Versicherung, Reserve).
- Break-even der laufenden Kosten: mit etwa fünf aktiven Premium-Abonnements.
- Amortisation der Gesamtinvestition: im konservativen Szenario innerhalb des ersten Jahres.
- Zielbild Jahr 3 (Basisszenario): etwa 800 zahlende Abonnenten und rund 24.000 Euro Jahresumsatz, bei insgesamt unter 50 Euro monatlicher Kostenbelastung.

---

# 2. Ausgangslage

## 2.1 Entwicklungsstand

Nach Repository-Stand sind umgesetzt: Reiseziel-Discovery, KI-Trip-Planer mit Plausibilitätsprüfung und deterministischem Fallback, Trip-Verwaltung, automatischer Destination-Aufbau über GeoNames (CC BY 4.0) und OpenStreetMap (ODbL), ein Admin-Bereich für das Affiliate-System inklusive Partner-Onboarding und verschlüsselter Credential-Ablage, Health-Endpoints, Docker-Deployment und eine CI-Pipeline (Composer Audit, PHPStan Level 9, PHPUnit, Migrationen gegen PostgreSQL). Seit dem 14. Dezember 2026 ist zusätzlich die vollständige Premium-Abrechnung über Mollie umgesetzt und getestet (Tarif- und Checkout-Seiten, Webhook mit API-Verifizierung und Idempotenz, Kündigung mit Restlaufzeit, Beleg-PDF mit den Pflichtangaben nach Paragraf 14 UStG, tägliche Billing-Synchronisation als Sicherheitsnetz, Feature-Gates zwischen Free- und Premium-Tier); der Produktivbetrieb bleibt bis zur Betreiber-Freigabe bewusst im Mollie-Testmodus, und ein ungesetzter Steuernummer-Platzhalter verhindert den Livegang automatisch (Details: Umsetzungsplan Premium-Billing im Repository). Offene Punkte vor einem öffentlichen Release sind im Release-Readiness-Audit des Repositorys dokumentiert.

## 2.2 Erkenntnisse aus dem Blog jenssmit.de

| Blog-Erkenntnis | Quelle | Übertragung auf YourTrip |
|---|---|---|
| Eigener MCP-Server in der Praxis, Schnittstellen für KI-Assistenten | MCP-Serie (Beiträge zur BlogAPI und den Härtungen) | Geplanter YourTrip-MCP-Endpunkt: Assistenten können Reiseplanung als Werkzeug aufrufen. Differenzierungsmerkmal gegenüber allen im Wettbewerbsvergleich erfassten Anbietern. |
| Modularer Monolith, gekapselte Modellanbindung (LlmGateway-Prinzip), Mandantentrennung, Testkultur | Enterprise-KI-Plattform-Serie (Architektur, Provider, Sicherheit, Meilensteine) | Geringe Baukosten durch Eigenleistung mit erprobten Mustern, Modellwechsel ohne Architekturänderung, geringes Betriebsrisiko durch Tests. |
| EU-Anbieter gegenüber US-Konzernen, Datenabfluss-Bewertung | Vergleichsbeitrag zu europäischer KI | Positionierung "KI aus Europa": Mistral als Modelllieferant, EU-Hosting, DSGVO-konforme Verarbeitung als Vertrauensargument. |
| KI-Agenten sortieren Buchungs- und Planungsplattformen neu | Beitrag "Wer in Zukunft den Tisch bucht" (agentische KI) | Strategische These: wer heute agentenfähig ist, wird von Assistenten auffindbar und nutzbar, bevor große Plattformen die Fläche besetzen. MCP-Endpunkt als First-Mover-Position im deutschsprachigen Markt. |
| Blog als etablierter Kanal mit KI-affinem Publikum | jenssmit.de mit eigenem MCP-Server, Portfolio-Aufbau | Marketingkanal mit null Euro Streukosten: Begleitserie zur Produktentwicklung, ehrliche Meilensteinberichterstattung wie bei der Enterprise-KI-Serie. |

---

# 3. Geschäftsidee und Produkt

YourTrip unterstützt Individualreisende, Paare, Familien und Roadtrip-Planer bei der Reiseplanung für Europa. Der Nutzer beschreibt seine Reisedaten, Wünsche und sein Budget, die KI erzeugt einen strukturierten Reiseentwurf (Etappen, Orte, Zeitplan), den der Nutzer bearbeitet, speichert und exportieren kann.

Produktprinzipien:

- Ehrliche Empfehlungen ohne Buchungsinteressen: YourTrip verkauft keine Reisen und erhält keine Provision für die Platzierung eines Angebots an prominenter Stelle.
- Datenquellen mit offenen Lizenzen (GeoNames, OpenStreetMap) statt teurer Content-Lizenzen.
- KI-Kostenkontrolle: deterministischer Fallback ohne API-Schlüssel, Nutzungslimits, Modellstrategie Mistral Small für Entwürfe.
- DSGVO und EU-Hosting als Produktmerkmal, nicht als Anhang.

---

# 4. Gründungskonzept: Nebengewerbe mit minimalen Kosten

## 4.1 Rechtsform und Anmeldung

YourTrip wird als Nebengewerbe zum bestehenden Einzelunternehmen betrieben. Konkret bedeutet das:

- **Gewerbeanmeldung:** Bei der zuständigen Gemeinde wird die Tätigkeit "Entwicklung und Betrieb einer internetbasierten Reiseplanungssoftware" als Nebengewerbe angemeldet beziehungsweise einer bestehenden Gewerbeanmeldung (GastroOS) als zusätzliche Tätigkeit hinzugefügt. Kosten je nach Gebührensatz der Gemeinde: 20 bis 60 Euro, einmalig.
- **Nebentätigkeit neben dem Hauptarbeitsverhältnis:** Der Arbeitgeber ist zu informieren, sofern der Arbeitsvertrag eine Anzeigepflicht für Nebentätigkeiten vorsieht. Der zeitliche Umfang von sechs bis zehn Stunden pro Woche bleibt deutlich unter kritischen Schwellen.
- **Krankenversicherung:** Solange die Tätigkeit nebengeordnet bleibt und der Gewinn die Geringfügigkeitswerte der gesetzlichen Krankenversicherung nicht überschreitet, entsteht keine gesonderte Meldepflicht. Vor dem Start ist die Grenze der eigenen Krankenkasse zu bestätigen (als Orientierung: ein Fünftel der monatlichen Beitragsbemessungsgrenze).
- **Handwerkskammer und Kammerzugehörigkeit:** keine Handwerksrolle; eine IHK-Mitgliedschaft folgt aus der Gewerbeanmeldung, Beiträge sind für kleine Nebengewerbe meist unterhalb der Mindestbeiträge oder auf Antrag reduziert.

## 4.2 Kleinunternehmerregelung (Paragraph 19 UStG)

Der Plan legt die Kleinunternehmerregelung zugrunde. Seit dem 1. Januar 2025 gelten die Grenzen von 25.000 Euro Gesamtumsatz im Vorjahr und 100.000 Euro im laufenden Jahr. Konsequenzen:

- Kein Umsatzsteuerausweis auf Rechnungen, Hinweis nach Paragraph 19 UStG im Impressum und auf Rechnungen.
- Keine Umsatzsteuervoranmeldung und keine Umsatzsteuerjahreserklärung, kein Vorsteuerabzug.
- Erlöse und Vorleistungen werden netto geplant, da keine Vorsteuer anfällt.

**Wichtige Einschränkung:** Die Grenze gilt für den Gesamtumsatz des Unternehmens, also für GastroOS und YourTrip zusammen. Da GastroOS zum ersten Quartal 2027 mit 50 Betatest-Partnern startet, ist ein kombiniertes Umsatz-Tracking von Beginn an Pflicht (siehe Abschnitt 9.3). Bei Überschreiten der 25.000-Euro-Grenze im Vorjahr endet die Regelung im Folgejahr; der Plan enthält dafür eine Übergangsoption (Preisanpassung um den Umsatzsteueranteil, Umstellung der Systeme innerhalb eines Monats).

## 4.3 Synergien mit GastroOS / visiongastro.de

| Position | Wiederverwendung aus GastroOS / Vision Gastro | Ersparnis für YourTrip |
|---|---|---|
| Serverbetrieb | Bestehender IONOS-VPS mit Docker, Traefik-Routing, Deployment per GitHub Actions | rund 60 bis 120 Euro jährlich an VPS-Grundmiete |
| Zahlungsabwicklung | Bestehendes Mollie-Konto (separates Website-Profil für YourTrip) | entfällt als separater Vertragsschluss, keine Einrichtungsgebühr |
| Rechtstexte-System | Platzhalterverfahren der GastroOS-Rechtstexte (Anbieterwerte über Umgebungsvariablen, §-19-Hinweis, Impressum-Route als statische Seite) | Reduzierung des rechtlichen Aufwands auf Pflege statt Neuentwicklung |
| Buchführung | Eine Einnahmenüberschussrechnung für das gesamte Einzelunternehmen, ein Konto, eine Steuererklärung | keine zweite Buchhaltung, keine doppelten Beratungskosten |
| Monitoring | GlitchTip-Fehlertracking, Web-Checks, geplanter Security-Pilot des Businesspiloten | rund 10 bis 20 Euro monatlich gegenüber externem Monitoring |
| Marketing | Blog jenssmit.de mit KI-affinem Publikum, LinkedIn-Präsenz | organischer Kanal ohne Medienbudget |

Die Synergien sind der Grund, warum die Fixkosten trotz eines produktionsreifen Stacks unter 20 Euro monatlich liegen.

---

# 5. Markt und Zielgruppen

## 5.1 Marktsituation

Die Online-Reiseplanung verlagert sich von statischen Ratgebern zu interaktiven Werkzeugen mit integrierter KI. Gleichzeitig ist das Vertrauensumfeld im Umbruch: Nutzer stellen verstärkt Fragen nach Datenabfluss an US-KI-Anbieter und nach ehrlichen Empfehlungen jenseits provisionierter Platzierungen. Im deutschsprachigen Raum gibt es bislang keinen etablierten KI-Reiseplaner, der sich explizit als EU-gehostete, DSGVO-konforme Alternative mit ehrlichem Abomodell positioniert.

## 5.2 Primäre Zielgruppen

- Individualreisende und Paare (25 bis 45 Jahre), digitalaffin, planen 2 bis 4 Reisen pro Jahr, aus Datenschutz- oder Preisgründen skeptisch gegenüber US-Abos.
- Familien, die Übersichtlichkeit, Budgetkontrolle und bearbeitbare Reiseentwürfe benötigen.
- Roadtrip- und Rundreiseplaner mit mehreren Etappen.
- KI-affine Nutzer der Blogleserschaft von jenssmit.de als Startkohorte für die geschlossene Beta.

## 5.3 Markteintritt

Eintritt über die eigene Reichweite (Blog, LinkedIn, Communities) mit einer geschlossenen Beta, danach öffentlicher Launch mit Premium-Abo. Der Eintritt bewusst ohne Medienbudget ist möglich, weil die Zielgruppe die Kanäle der eigenen Publikation bereits abdeckt.

---

# 6. Wettbewerbsanalyse

## 6.1 Direkter Wettbewerb (KI-Reiseplaner)

| Wettbewerber | Modell / Preis | Stärken | Schwächen aus Sicht von YourTrip |
|---|---|---|---|
| PlanYourTrip (planyourtrip.travel) | Kostenlos, KI-Assistent mit Tageslimit an Nachrichten | Deutschsprachig, etabliert, Rundreiseplaner mit Karte und Budget | kein erkennbares Premium-Modell, keine EU-KI-Positionierung, keine agentenfähige Schnittstelle |
| Wanderlog | Pro ab 39,99 US-Dollar pro Jahr | Kartenfirst, Teamfunktionen, große Nutzerbasis, starke SEO-Integration (Tripadvisor-Umfeld) | US-Anbieter, Drittland-Hosting, kein DSGVO-Fokus, kein deutscher Support |
| TripIt (SAP Concur) | Pro 49 US-Dollar pro Jahr | automatische Itinerary-Erstellung aus Buchungsmails, stark bei Vielfliegern | kein KI-Planer, US-Hosting, Organisations- statt Planungswerkzeug |
| your-trips.de | Kostenlos, Zuspruch über Spenden | Nischenfunktionen Travelmap, Bucketlist | funktional enge Basis, kein KI-Planer; markenrechtlich relevant: hohe Namensähnlichkeit zu "YourTrip" |
| yourtrip.de | unklar (älteres Reiseangebot eines Betreibers aus Paderborn) | lange online, zeichenidentisch zur eigenen Domain ohne Bindestrich | erkennbar eingeschränkter Betrieb; Zeichenähnlichkeit bei jedem eigenen Marktauftritt zu beachten |
| Generische KI-Assistenten (ChatGPT, Gemini, Copilot) | 20 bis 30 US-Dollar monatlich | sehr starke Entwurfsgenerierung, riesige installierte Basis | keine persistente Reiseumgebung, keine lizenzierten Bestandsdaten, kein Live-Produkt, Datenschutzbedenken im Zielpublikum |

## 6.2 Indirekter Wettbewerb

- OTA- und Metasuche-Planer (Booking, Expedia, Tripadvisor): mächtige Werkzeuge, deren Erlösmodell die Platzierung eigener Buchungsangebote ist. Kein Interesse an ehrlicher, provisionierter Reihenfolge.
- Reiseblogs mit Planungsratgebern (Content statt Werkzeug).
- Reiseführer-Verlage und Offline-Planung (Tabellen, Karten).

## 6.3 Differenzierung

1. **Ehrlicher Fixpreis ohne Buchungsinteressen:** YourTrip verkauft das Werkzeug, nicht die Platzierung. Affiliate-Links sind klar gekennzeichnet und beeinflussen die Planungslogik nicht.
2. **EU-Stapel als Produktmerkmal:** Hosting in Deutschland, KI von Mistral (EU-Anbieter), DSGVO-konforme Verarbeitung, transparente Datenlöschung. Kein im Wettbewerb erfasster direkter Konkurrent bietet dies im deutschsprachigen Markt an.
3. **Agentenfähigkeit (MCP-Endpunkt):** als strategische Wette auf die im Blog begründete These, dass KI-Assistenten zu den Planungs- und Buchungskanälen der Zukunft werden. Wer als Werkzeug von Assistenten auffindbar ist, bekommt neue Nutzer ohne Marketingkosten.
4. **Preisuntergrenze:** 3,99 Euro monatlich beziehungsweise 34,99 Euro jährlich liegt unter allen erfassten Premium-Wettbewerbern (39,99 bis 49 US-Dollar jährlich) und unter der psychologischen Fünf-Euro-Schwelle.

## 6.4 Markenrechtliche Einordnung und Fahrplan (Pflichtaufgabe)

**Ausgangslage.** Die Domain yourtrip.eu ist seit über zehn Jahren im Besitz des Gründers. Im relevanten Umfeld existieren zwei Drittangebote mit ähnlichen Zeichen: your-trips.de (Reiseplanung, Bucketlist, Travelmap) und yourtrip.de (älteres Reiseangebot, Betreiber aus Paderborn). Diese Analyse ist Planungsgrundlage und ersetzt keine Rechtsberatung.

**Zwischenergebnis der Indizienrecherche (14. Dezember 2026).** Die offiziellen Register (DPMAregister, EUIPO eSearch, TMview, WIPO-Datenbank) sperren den automatisierten Zugriff; eine maschinelle Registerabfrage ist nicht möglich, die manuelle Registerprüfung bleibt deshalb Pflicht. Die Auswertung aller über Suchmaschinen indizierten Markendatenbanken (Unionsmarken, USPTO) ergab keinen Treffer für YourTrip, Your-Trip oder YourTrips als eingetragene Marke. Die einzige nahe Unionsmarke ist Eurotrip - Your trip to the world (EUTM 010262996, Inhaber SC Eurotrip 2008 SRL, Rumänien); es handelt sich um ein anderes Zeichen, das in der Ähnlichkeitsprüfung mitzuprüfen ist. Zur Betreiberseite: yourtrip.de ist ein erkennbar inaktives privates Reiseprojekt von Marcel Kaup (Paderborn); dessen Unternehmen AKPservices GmbH (HRB 7936, Amtsgericht Paderborn) ist im Bereich EDV-Anwendungen und E-Procurement für die Automobilindustrie tätig, ohne erkennbaren Bezug zu Reiseleistungen. Für your-trips.de ist kein Betreiber, kein Impressum und keine merkliche gewerbliche Aktivität erkennbar; es handelt sich um ein über Spenden unterstütztes PHP-Nischenprojekt. Beide Seiten zeigen keine Anzeichen markenrechtlicher Aktivität. Wichtige Einschränkung: deutsche Nationalmarken sind nicht über Suchmaschinen indizierbar; das Ausbleiben von Treffern ersetzt die manuelle Registerprüfung nicht.

**Rechtliche Einordnung.**

1. **Bloßer Domainbesitz begründet keine Kennzeichenrechte.** Die Registrierung einer Domain verschafft nur ein vertragliches Nutzungsrecht gegenüber der Registrierungsstelle. Eigene Marken- oder Namensrechte entstehen daraus nicht. Die reine Haltedauer von yourtrip.eu schützt daher nicht automatisch vor Ansprüchen Dritter.
2. **Entscheidend ist die tatsächliche Nutzung.** Wer die Domain über Jahre als Bezeichnung eines realen Angebots im geschäftlichen Verkehr genutzt hat, erwirbt eine geschäftliche Bezeichnung (Paragraf 5 MarkenG) mit Priorität ab der Nutzungsaufnahme; der Schutzbereich entspricht dem Umfang der damaligen erkennbaren Nutzung. War die Domain über die Jahre geparkt oder ohne eigenes Angebot erreichbar, entsteht keine solche Position; dann ist die Haltedauer rechtlich bedeutungslos. Die eigene Nutzungshistorie ist deshalb lückenlos zu dokumentieren (Wayback-Machine-Snapshots, Screenshots, frühere Inhalte).
3. **Das Register schlägt den Domainbesitz.** Verwechslungsgefahr droht markenrechtlich vor allem durch eingetragene Zeichen (Paragraf 14, Paragraf 15 MarkenG). Ob YourTrip, Your-Trip oder Your-Trips als deutsche oder Unionsmarke eingetragen sind, entscheidet die Registerrecherche (DPMAregister, EUIPO eSearch; relevante Klassen unter anderem 9, 35, 39, 41, 42, 43), nicht der Besitzstand einer Domain.
4. **Schwacher Zeichencharakter hilft.** Your trip (deine Reise) beschreibt den Gegenstand von Reiseangeboten und ist als Zeichen schwach ausgeprägt. Je beschreibender ein Zeichen, desto kleiner sein Schutzbereich und desto geringer die Verwechslungsgefahr bei Abweichungen. Das spricht gegen übertriebene Zurückhaltung und für eine nüchterne Kollisionsbewertung.
5. **Nichtbenutzte Marken verfallen.** Eine eingetragene Marke, die fünf aufeinanderfolgende Jahre für die relevanten Dienstleistungen nicht ernsthaft benutzt wurde, unterliegt dem Benutzungszwang und kann gelöscht werden; Löschungsantrag beziehungsweise Einwand im Streitfall entziehen einer solchen Marke die Durchsetzbarkeit.

**Fahrplan (Reihenfolge verbindlich):**

1. Registerrecherche (Identität und Ähnlichkeit) für YourTrip, Your-Trip und Your-Trips beim DPMA und EUIPO, dokumentiertes Ergebnis.
2. Nutzungsnachweis für yourtrip.eu erstellen, sofern eine aktive Nutzung stattfand; andernfalls realistisch einordnen (kein älteres Recht aus der Haltedauer).
3. Eigene Wortmarkenanmeldung YourTrip beim DPMA (Grundgebühr umfasst drei Klassen, elektronische Anmeldung günstiger als Papierform; Planwert 250 bis 290 Euro). Die eigene Anmeldung schafft Zeitrang ab dem Anmeldetag und damit die stärkste verfügbare Position für alle künftigen Konflikte.
4. Bei Kollision: Abgrenzung über eigenständige Wortbildmarke oder Logo und klar getrennte Darstellung; im äußersten Fall Umbenennung, solange noch kein Markenaufwand entstanden ist.
5. Anwaltliche Erstprüfung der Rechercheergebnisse (siehe Investitionsplan), bevor in Markenaufbau, Design oder Werbung investiert wird.

**Ergebnis für die Planung:** Der langjährige Domainbesitz ist ein starkes Indiz für die Ernsthaftigkeit des Vorhabens, aber er ist kein Rechtstitel. Die rechtlich saubere Absicherung entsteht durch die Kombination aus dokumentierter Nutzungshistorie, Registerrecherche und eigener Markenanmeldung. Alle drei Schritte sind im Investitions- und Meilensteinplan verankert; das Budget bleibt auch mit Markenanmeldung im Low-Budget-Rahmen.

---


# 7. Monetarisierung: Premium-Abo zuerst

## 7.1 Tarifmodell

| Funktion | Free | Premium |
|---|---|---|
| Ziel-Discovery und Inspiration | ja | ja |
| KI-Reiseentwürfe | begrenzt (Kontingent pro Monat) | unbegrenzt |
| Reisen speichern und bearbeiten | ja (begrenzte Anzahl) | unbegrenzt |
| PDF-Export und druckfertige Reiseunterlagen | nein | ja |
| Budget-Tracking im Trip | Basis | vollständig |
| Prioritäts-Support | nein | ja |

**Preis:** 3,99 Euro monatlich, 34,99 Euro jährlich (Vorteil von rund zwei Monaten). Kleinunternehmerpreise, kein Umsatzsteuerausweis.

## 7.2 Zahlungsabwicklung

Abwicklung über das bestehende Mollie-Konto mit einem separaten Website-Profil für yourtrip.eu. Mollie hat keine monatliche Grundgebühr, Kosten entstehen ausschließlich je Transaktion (in der Größenordnung von zwei bis drei Prozent inklusive PayPal-Anteil). Die Abrechnung erfolgt jährlich bevorzugt, um Transaktionsgebühren und Verwaltungsaufwand zu senken.

## 7.3 Affiliate-Erlöse als ergänzende Säule

Das Affiliate-System ist technisch fertig aufgebaut (Partnerkatalog, Onboarding mit Testlink-Zwang, Klick-Statistik). Provisionen für Unterkünfte und Aktivitäten (Netzwerke und Partnerprogramme der großen OTA- und Aktivitätsanbieter) werden mit realistischen zwei bis acht Prozent je vermitteltem Umsatz angesetzt und erst ab nennenswertem Traffic (ab Phase D der Markteinführung) als Erlösquelle eingeplant. Affiliate-Kennzeichnung ist rechtskonform umzusetzen (Abschnitt 10).

---

# 8. Marketing- und Vertriebsstrategie (Budget: 0 Euro Streukosten)

- **Blog-Begleitserie auf jenssmit.de:** Entstehung des Reiseplaners, ehrliche Meilensteine, Technikentscheidungen. Das Publikum der KI-Serien ist identisch mit der Zielgruppe der Beta.
- **Produkt-Landingpage mit klarer EU-Positionierung:** DSGVO, EU-Hosting, Mistral, Preis. Nutzt das Muster der etablierten Landingpage-Arbeit aus GastroOS.
- **SEO-Content:** Planungsvorlagen für wiederkehrende Suchintentionen ("Rundreise planen", "Städtereise 3 Tage"), generiert aus den im Produkt vorhandenen Destination-Daten.
- **Communities und Fachpublikum:** MCP-Endpunkt als Story für die KI-Community, Developer-Blog-Beiträge, LinkedIn.
- **Empfehlungsprogramm (später):** ein kostenloser Premium-Monat je geworbenem zahlendem Nutzer, erst nach Stabilisation des Bestands.

---

# 9. Finanzplan

## 9.1 Laufende Fixkosten (Ziel: unter 20 Euro monatlich)

| Kostenposition | Euro monatlich | Anmerkung |
|---|---:|---|
| Domain yourtrip.eu (Verlängerung der Bestandsdomain) | 1,25 | rund 15 Euro jährlich |
| Hosting (Container auf bestehendem VPS) | 0 | geteilt mit GastroOS, Ressourcenlimits für den YourTrip-Container |
| Buchführung (EÜR selbst, ELSTER) | 0 | eine Gewinnermittlung für das gesamte Einzelunternehmen |
| Rechtstexte (Generatoren, Eigenpflege) | 0 | Einmalaufwand siehe Investitionsplan |
| Betriebshaftpflicht / IT-Versicherung | 8 | als erweiterte Deckung zusammen mit GastroOS zu verhandeln |
| Monitoring, Backups, Fehlertracking | 0 bis 2 | GlitchTip und S3-Speicher vorhanden |
| Reserve (Domain-Wechsel, Ausfälle, Kleinkosten) | 5 | Puffer für Unvorhergesehenes |
| **Summe Fixkosten** | **rund 14 bis 16** | deutlich unter dem Leitwert von 20 Euro |

## 9.2 Variable Kosten

- **KI-API (Mistral Small):** Listenpreis rund 0,15 US-Dollar je Million Eingabe- und 0,60 US-Dollar je Million Ausgabetokens. Ein Reiseentwurf (grob 3.000 Eingabe- und 4.000 Ausgabetokens) kostet damit unter einem halben Cent. Der Plan kalkuliert mit dem zehnfachen Wert als Puffer (fünf Cent je Kalkulationsentwurf) und einem harten Monatslimit von 10 Euro im Gateway. Der deterministische Fallback ohne API-Schlüssel begrenzt das Risiko zusätzlich.
- **Zahlungsgebühren (Mollie):** zwei bis drei Prozent je Transaktion.
- **Überschreitungsschutz Server:** steigt die Auslastung des gemeinsamen VPS dauerhaft über 80 Prozent, wird ein kleiner dedizierter VPS (rund 5 bis 7 Euro monatlich) angeschafft. Erst dann verlässt das Modell das 50-Euro-Budget.

**Budgetnachweis:** 16 Euro Fixkosten + 10 Euro KI-Limit + Reserve ergibt rund 30 Euro im Worst Case des Normalbetriebs, inklusive Affiliate-Verwaltung und Peaks unter 50 Euro. Der vom Nutzer gesetzte Leitwert wird eingehalten.

## 9.3 Umsatz und Ergebnis (36 Monate, Szenarien)

Annahmen: Jahresabo 34,99 Euro bevorzugt, Mischpreis 3,20 Euro je Nutzermonat nach Kündigungsraten, Free-zu-Premium-Konversion zwei bis vier Prozent, Kündigung unter fünf Prozent monatlich.

| Kennzahl | Konservativ | Basis | Optimistisch |
|---|---|---|---|
| Zahlende Abonnenten Ende Jahr 1 | 30 | 80 | 150 |
| Umsatz Jahr 1 | rund 900 Euro | rund 2.400 Euro | rund 4.500 Euro |
| Zahlende Abonnenten Ende Jahr 2 | 150 | 300 | 600 |
| Umsatz Jahr 2 | rund 4.500 Euro | rund 9.000 Euro | rund 18.000 Euro |
| Zahlende Abonnenten Ende Jahr 3 | 400 | 800 | 1.500 |
| Umsatz Jahr 3 | rund 12.000 Euro | rund 24.000 Euro | rund 45.000 Euro |
| Ergebnis vor Steuern Jahr 1 | rund +500 Euro | rund +1.900 Euro | rund +4.000 Euro |
| Ergebnis vor Steuern Jahr 3 | rund +11.000 Euro | rund +22.500 Euro | rund +42.500 Euro |

Beispielrechnung Basis Jahr 1: 2.400 Euro Umsatz abzüglich rund 70 Euro Zahlungsgebühren, rund 120 Euro KI-Kosten, rund 190 Euro Fixkosten ergibt rund 2.020 Euro Aufwand und ein positives Ergebnis ab dem zweiten Quartal.

**Kleinunternehmer-Monitoring:** Da GastroOS und YourTrip zusammen auf die 25.000-Euro-Grenze des Vorjahresumsatzes anzurechnen sind, wird ab dem ersten zahlenden Kunden ein monatlicher kombinierter Umsatzreport geführt (eine Tabelle, zwei Spalten, automatisiert aus Mollie). Ab einem kombinierten Jahreslauf von 20.000 Euro werden Rückstellungen für die Umsatzsteuerpflicht gebildet.

## 9.4 Break-even

- Operativ: rund fünf aktive Premium-Abonnenten decken die laufenden Fixkosten von rund 16 Euro.
- Investition: die einmaligen Pflichtkosten von 20 bis 210 Euro amortisieren sich im konservativen Szenario innerhalb des ersten Jahres.

---

# 10. Investitionsplan

| Position | Einmalige Kosten | Priorität |
|---|---:|---|
| Gewerbeanmeldung beziehungsweise Ergänzung der Tätigkeit | 20 bis 60 Euro | Pflicht vor Launch |
| Domain yourtrip.eu (Bestandsdomain seit über zehn Jahren; laufende Verlängerung) | 0 Euro | entfällt als Investition |
| Eigene Wortmarkenanmeldung YourTrip beim DPMA (Grundgebühr umfasst drei Klassen) | 250 bis 290 Euro | dringend empfohlen vor dem Marktauftritt |
| Logo und Schlüsselvisuals (KI-generiert, Eigenleistung) | 0 Euro | Pflicht, Eigenleistung |
| Rechtstexte: Generator-Dienste und Eigenpflege (Impressum, DSGVO, AGB, Widerruf, Consent) | 0 bis 150 Euro | Pflicht vor Launch |
| Marken- und Namensrecherche (DPMA / EU-IPO) | 0 bis 300 Euro | dringend empfohlen wegen your-trips.de |
| Anwaltliche Erstprüfung der AGB und Datenschutzerklärung | 250 bis 500 Euro | optional, empfohlen vor dem ersten zahlenden Kunden |
| Testgeräte und Entwicklungsumgebung | 0 Euro | vorhanden |
| Optionales Startmarketing (Werbung, Preisspiegel-Portale) | 0 bis 100 Euro | optional |
| **Summe Pflichtpositionen** | **rund 20 bis 210 Euro** | |
| **Summe inklusive aller Optionalpositionen (Markenanmeldung, Recherche, anwaltliche Prüfung, Marketing)** | **rund 1.400 Euro** | |

Finanzierung vollständig aus Eigenmitteln, keine Fremdfinanzierung, kein Kapitalbedarf über das Privatvermögen hinaus.

---

# 11. Buchführung und Steuern (Low-Budget-Modell)

## 11.1 Rahmen

- **Gewinnermittlungsart:** Einnahmenüberschussrechnung (Paragraph 4 Abs. 3 EStG), Anlage EÜR mit der jährlichen Einkommensteuererklärung über Mein ELSTER. Als Kleinunternehmer entfällt die Umsatzsteuer-Voranmeldung vollständig.
- **Organisation:** ein separates Girokonto ausschließlich für Unternehmenszahlungen (Kontotrennung vom Privatkonto, deutlich unter einem Geschäftskonto mit Grundgebühr). Alle Einnahmen laufen über Mollie, damit ist jede Buchung digital belegt.
- **Belegablage:** digital, geordnet nach Jahr und Eingangsart, Aufbewahrung zehn Jahre.
- **Vermögensgegenstände:** geringwertige Wirtschaftsgüter werden sofort abgesetzt; Investitionen über 250 Euro sind im Plan nicht vorgesehen.
- **Gewerbesteuer:** Freibetrag 24.500 Euro; kombinierte Gewinne beider Tätigkeiten bleiben in der Planungsperiode voraussichtlich darunter, eine Gewerbesteuererklärung wird erst bei Annäherung an den Freibetrag vorbereitet.
- **Externe Unterstützung:** keine laufende Steuerberatung im Plan. Eine einmalige Beratung (rund 100 bis 200 Euro) wird unmittelbar vor dem ersten zahlenden Kunden empfohlen, um Abrechnung von Abo-Umsätzen und Affiliate-Provisionen (zuflussorientierte Besteuerung, ausländische Partnerprogramme) einmalig richtig aufzusetzen.
- **Synergie:** Da GastroOS im selben Einzelunternehmen betrieben wird, fallen Buchführung und Steuererklärung nur einmal an. Die anteiligen Gemeinkosten (VPS, Versicherung, Domains) werden intern sauber auf die Projekte verteilt.

## 11.2 Werkzeuge

Buchführung mit einem kostenlosen EÜR-Werkzeug oder einer strukturierten Tabellenlösung plus ELSTER, Zahlungsabgleich gegen die Mollie-Exporte. Der bereits geplante Finanz-Pilot des Businesspiloten (Mollie-API-Anbindung, Steuerfristen-Kalender) kann beide Projekte gemeinsam abdecken.

---

# 12. Rechtstexte und Compliance (Low-Budget-Strategie)

Strategie: Rechtstexte werden einmalig mit Generator-Diensten erstellt, auf die Produktrealität angepasst und dann selbst gepflegt. Das Platzhalterverfahren der GastroOS-Rechtstexte (Anbieterwerte über Umgebungsvariablen, getrennte Auslieferung ohne SPA-Fallback) wird übernommen, damit Impressum und Rechtstexte für YourTrip technisch sauber getrennt liegen.

Pflichtdokumente vor dem Launch:

1. **Impressum** (Paragraph 5 DDG, Paragraph 18 MStV) mit Anbieterkennung und Kleinunternehmerhinweis nach Paragraph 19 UStG.
2. **Datenschutzerklärung** einschließlich Beschreibung der KI-Verarbeitung (Mistral, EU-Auftragsverarbeitung), Verarbeitungsverzeichnis und Datenlöschung; das Thema des Blogvergleichs EU-Anbieter gegen US-Konzerne wird hier zum einlösenden Produktversprechen.
3. **Auftragsverarbeitungsverträge:** Mistral, Mollie, IONOS, E-Mail-Versand, GlitchTip. AVV-Nachweise werden zentral abgelegt (Muster aus GastroOS).
4. **AGB für Abonnements** mit Kündigungsbutton für Verbraucher (Gesetz für faire Verbraucherverträge), Preisen in Euro ohne Umsatzsteuer, Zahlungs- und Erstattungsregeln.
5. **Widerrufsbelehrung** mit Verlusthinweis bei sofortigem Vertragsbeginn (digitale Inhalte, Sofortstart des Premium-Modus).
6. **Preisangaben:** monatlicher Preis als Grundpreis, jährlicher Preis als Gesamt- und monatlicher Umrechnungspreis, keine versteckten Kosten.
7. **Affiliate-Kennzeichnung:** Werbung und Verlinkung als Werbung erkennbar (platzierungsklar, Partnername sichtbar).
8. **Cookie- und Consent-Konzept:** technisch notwendige Cookies ohne Consent-Pflicht, sonstiger Messaufbau nur einwilligungsbasiert.
9. **Markenprüfung "YourTrip" wegen your-trips.de und yourtrip.de (siehe Abschnitt 6.4) vor jedem Invest in die Marke.**

Datengrundlagen: GeoNames unter CC BY 4.0 und OpenStreetMap unter ODbL erfordern korrekte Attribution; die Lizenzhinweise sind fest im Produkt zu verankern (bereits im Repository dokumentiert).

---

# 13. Serverbetrieb (Kosten: nahe null)

## 13.1 Betriebsumgebung

YourTrip läuft als eigenständiges Docker-Compose-Projekt auf dem bestehenden IONOS-VPS neben GastroOS, jenssmit.de und den Hilfeseiten. Das Routing übernimmt der vorhandene Reverse-Proxy, die Domain yourtrip.eu zeigt auf denselben Host. Ressourcenlimits (CPU und Speicher pro Container) verhindern, dass YourTrip die anderen Projekte beeinträchtigt.

## 13.2 Betriebs- und Sicherheitskonzept

- **Health-Endpoints:** vorhandene Endpunkte für Liveness und Readiness (Datenbankprüfung) werden in das bestehende Web-Check-Setup aufgenommen.
- **Fehlertracking:** bestehende GlitchTip-Instanz, eigener DSN für YourTrip.
- **Monitoring:** der geplante Security-Pilot des Businesspiloten erweitert seine Web-Checks (Erreichbarkeit, TLS-Restlaufzeit, Impressum-Regression) um yourtrip.eu. Projektspezifische Warnungen (PHP-Schwachstellen analog dem PHP2Shell-Vorfall) greifen für den YourTrip-Container automatisch, weil derselbe PHP-Basisimage-Pin-Prozess genutzt wird.
- **Backups:** tägliches pg_dump des YourTrip-Schemas in den bestehenden Objektspeicher (drei Generationen), vor jedem Deployment ein Backup im Workflow (bereits im Repository so eingerichtet).
- **Deployment:** GitHub Actions auf Push auf main, Secrets als einzelne GitHub-Secrets nach dem bereits dokumentierten Muster. Keine Zugangsdaten im Repository oder Image.
- **Recovery-Ziel:** Wiederanlauf innerhalb einer Stunde, Datenverlust maximal 24 Stunden. Für ein Reiseplanungswerkzeug ohne Buchungsdaten akzeptabel.

## 13.3 Ausbaupfad

Bis 500 gleichzeitige Nutzer ist der gemeinsame VPS ausreichend. Danach Umzug auf einen dedizierten kleinen VPS (rund 5 bis 7 Euro monatlich) mit unverändertem Compose-Setup; der Plan hält das Budgetziel auch dann ein.

---

# 14. Umsetzungsplan (Meilensteine)

| Zeitraum | Meilenstein | Kriterium |
|---|---|---|
| Dezember 2026 | Businessplan verabschiedet, Registerrecherche (DPMA, EUIPO) dokumentiert, Nutzungsnachweis yourtrip.eu erstellt, eigene Markenanmeldung eingereicht, Rechtstexte-Entwürfe | Rechercheergebnis liegt vor, Markenanmeldung hat Zeitrang |
| Januar 2027 | Gewerbeanmeldung (mit GastroOS-Anmeldung koordiniert), Staging-Deployment auf dem VPS, Mollie-Website-Profil | Anmeldung bestätigt, Staging über HTTPS erreichbar |
| Februar bis März 2027 | Geschlossene Beta über Blog-Leserschaft, Preistest, seitenspezifische Rechtstexte live | 50 bis 200 Beta-Nutzer, Feedback zu KI-Qualität und Preis |
| April 2027 | Öffentlicher Launch mit Premium-Abo, Rechtstexte final, Widerruf und Kündigungsbutton geprüft | erster zahlender Kunde |
| Zweites Quartal 2027 | Affiliate-Partner aktiviert (getrennte Kennzeichnung, kein Einfluss auf Planungslogik) | zwei Partner mit bestätigten Testlinks |
| Drittes Quartal 2027 | MCP-Endpunkt in Beta, Begleitbeitrag auf jenssmit.de | Agent kann einen Reiseentwurf über MCP erzeugen |
| Viertes Quartal 2027 | Jahresauswertung, kombinierte Umsatzprüfung gegen die Kleinunternehmergrenze, Entscheidung über Ausbaustufe (USt-Option, dedizierter VPS) | Plan-Ist-Vergleich liegt vor |

Die Reihenfolge ist bewusst mit dem GastroOS-Launch (erstes Quartal 2027) verschränkt: Anmeldungen und rechtliche Vorarbeiten fallen zusammen, die Betabetreuung von YourTrip beginnt erst nach dem GastroOS-Betastart.

---

# 15. Risiken und Gegenmaßnahmen

| Risiko | Eintrittswahrscheinlichkeit | Wirkung | Gegenmaßnahme |
|---|---|---|---|
| Zeitkonflikt mit Hauptberuf und GastroOS | hoch | Verzögerung des Launch | Meilensteine hinter GastroOS-Betastart gelegt, sechs bis zehn Wochenstunden als Obergrenze, kein Launch unter Zeitdruck |
| Markenkonflikt mit Drittzeichen (your-trips.de, yourtrip.de, mögliche eingetragene Marken) | mittel | Umbenennung nach Invest | Registerrecherche und eigene Markenanmeldung vor jedem Markenaufwand, dokumentierte Nutzungshistorie der Bestandsdomain, Umbenennung vor dem Launch als Rückfalloption |
| Plattformrisiko: generische KI-Assistenten übernehmen Reiseplanung vollständig | mittel | Preis- und Relevanzverlust | MCP-Endpunkt macht YourTrip zum Werkzeug der Assistenten statt zum Opfer; Daten- und Speicherfunktion als eigenständiger Wert bleibt |
| USt-Grenze durch kombinierte Umsätze mit GastroOS | mittel | Übergang zur Umsatzsteuerpflicht | monatlicher kombinierter Umsatzreport, Rückstellungen ab 20.000 Euro Lauf | 
| KI-Kostenausbruch | niedrig | Budgetüberschreitung | Monatslimit im Gateway, Fallback ohne API-Schlüssel, Modellstrategie Small zuerst |
| Ressourcenkonflikt auf dem gemeinsamen VPS | niedrig | Performanceeinbruch aller Projekte | Container-Limits, Ausbaupfad auf dedizierten VPS definiert |
| Vertrauensverlust bei Beta-Problemen | niedrig | schlechter Start in der eigenen Community | ehrliche Berichterstattung wie in der Blogserie, Beta bewusst klein |

---

# 16. Kennzahlen zur Steuerung

- **Conversion Free zu Premium:** Ziel zwei bis vier Prozent; Korrekturschalter Preis und KI-Kontingent.
- **Kündigung:** unter fünf Prozent monatlich; Auslöser für Winback und Produktverbesserung.
- **KI-Kosten je Nutzermonat:** unter 0,05 Euro; Alarm im Gateway bei Monatslimit.
- **Fixkosten:** monatlicher Soll-Ist-Abgleich gegen die 20-Euro-Grenze.
- **Kombinierter Umsatz GastroOS + YourTrip:** Ampelgrün bis 15.000 Euro, Gelb ab 20.000 Euro (Rückstellung), Rot bei Erreichen der 25.000-Euro-Vorjahrsgrenze.
- **Betrieb:** Verfügbarkeit, Fehlerquote im GlitchTip, Backup-Erfolg täglich grün über den Security-Pilot.

---

# 17. Quellen und Annahmenstatus

**Verifiziert (externe Quellen, Stand Dezember 2026):**

- Kleinunternehmergrenzen 25.000 Euro Vorjahr und 100.000 Euro laufendes Jahr: IHK Stuttgart, finanz.de.
- Mollie ohne Grundgebühr, transaktionsbasierte Kosten in der Größenordnung von zwei Prozent je Zahlung: mollie.com/de/pricing, unabhängige Vergleiche.
- Mistral Small: rund 0,15 US-Dollar Eingabe und 0,60 US-Dollar Ausgabe je Million Tokens: Mistral-Preislisten und unabhängige Preisdatenbanken (Oktober bis Dezember 2026).
- Wanderlog Pro 39,99 US-Dollar jährlich, TripIt Pro 49 US-Dollar jährlich: unabhängige Vergleiche, geprüft November 2026.
- PlanYourTrip kostenlos mit KI-Tageslimit: planyourtrip.travel.
- your-trips.de als bestehendes Nischenprodukt: your-trips.de; yourtrip.de als älteres Drittangebot (Impressum Paderborn).
- Kennzeichenrechtliche Grundlagen (kein Kennzeichenrecht aus bloßer Domainregistrierung; Benutzungszwang; Verwirkung nach Paragraf 21 MarkenG; DPMA-Gebührenordnung mit Grundgebühr für drei Klassen): gesetze-im-internet.de (MarkenG), dejure.org, bettinger.de, dpma.de.

**Aus dem eigenen Umfeld verifiziert:**

- Repository-Stand Jens-Smit/Your-Trip (Stack, Affiliate-Admin, Health-Endpoints, Deployment-Workflow, Release-Audit).
- GastroOS-Betriebsumgebung (IONOS-VPS, Docker, Traefik, GlitchTip, Mollie, Rechtstexte-Platzhalterverfahren) und Businesspilot-Ausbauplanung.
- Blog-Erkenntnisse aus jenssmit.de (MCP-Serie, Enterprise-KI-Plattform-Serie, EU-KI-Vergleich, Beitrag zur agentischen KI).

**Planungsannahmen (vor Launch zu validieren):** Konversions- und Kündigungsraten, Preisannahmen 3,99 Euro monatlich und 34,99 Euro jährlich, Affiliate-Provisionsspanne zwei bis acht Prozent, Szenariozahlen für Abonnenten.

---

# 18. Abschließende Bewertung

YourTrip lässt sich mit einem einmaligen Aufwand von rund 35 bis 230 Euro und laufenden Fixkosten von rund 16 Euro monatlich als Nebengewerbe gründen und betreiben, weil vier Voraussetzungen zusammenkommen: ein fertiges Produkt, eine geteilte Infrastruktur, die Kleinunternehmerregelung und ein Erlösmodell, das ab fünf zahlenden Kunden trägt. Die Risikostruktur ist beherrschbar, der Zeitkonflikt mit Hauptberuf und GastroOS ist durch die Meilensteinreihenfolge entschärft.

Die strategische Wette ist klar: YourTrip positioniert sich nicht als noch ein Reiseplaner, sondern als das EU-konforme, ehrlich bepreiste, agentenfähige Werkzeug der nächsten Planungsgeneration. Genau diese These wurde im eigenen Blog öffentlich entwickelt, das Produkt kann sie einlösen, und der Blog ist zugleich der kostengünstigste Vertriebskanal in den Markt.
