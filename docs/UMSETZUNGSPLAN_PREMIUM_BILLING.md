# Umsetzungsplan Premium-Abrechnung (Mollie) für YourTrip

**Version:** 1.0 (14. Dezember 2026)
**Ziel:** Vollwertiges Premium-Abo (monatlich und jährlich) über Mollie, orientiert an der produktionserprobten Mollie-Integration von GastroOS
**Verbindliche Grundlagen:** AGENT_GUIDELINES.md, docs/IMPLEMENTIERUNGSAUFTRAG.md (Konventionsrahmen), feature-status.md, docs/YourTrip_Release_Readiness_Audit.md
**Referenzimplementierung:** Jens-Smit/GastroOS (MollieService, BillingSyncCommand, Subscription/Plan/Invoice, MollieClientMock)

---

# 1. Ziel und Nicht-Ziele

## Ziel

- Premium-Tarif mit zwei Laufzeiten: monatlich (Planwert 3,99 Euro) und jährlich (Planwert 34,99 Euro), Kleinunternehmerpreise ohne Umsatzsteuerausweis.
- Freemium statt Vollgating: der Free-Tier bleibt vollständig nutzbar, Premium schaltet zusätzliche Kapazität und Funktionen frei.
- Kommerzieller Testlauf im Mollie-Testmodus, Livegang gekoppelt an Gewerbeanmeldung und Steuernummer (gleiche Sequenz wie GastroOS M1/M2).
- Verbraucherkonforme Abwicklung: sofortige Aktivierung mit Verlustbelehrung, Kündigungsbutton, fortlaufende Belege mit allen Pflichtangaben.

## Nicht-Ziele für die erste Ausbaustufe

- Add-ons, Rabatte, Gutschein- und Referal-Codes (GastroOS-Felder bleiben bewusst unportiert).
- Tarifwechsel zur Laufzeit (Wechsel erst mit neuem Abo nach Laufzeitende).
- Mehrwährungen, B2B-Vertrieb, Rechnungsversand per Post.
- Vollgating über einen AccessSubscriber wie in GastroOS (dort sperrt der Subscriber die gesamte App; hier ist der Free-Tier das Produkt).

---

# 2. Übernahme aus GastroOS und bewusste Abweichungen

| GastroOS-Komponente | Übernahme | Anpassung für YourTrip |
|---|---|---|
| Paket mollie/mollie-api-php (^3.9) | voll | keine (gleiche Version) |
| Paket dompdf/dompdf (^3.1, Beleg-PDF) | voll | nur für Premium-Belege und Reise-PDF |
| MollieService (createPayment, handleWebhook, handlePaidPayment, handleFailedPayment, advanceNextBillingDate, resolveDefaultMandateId, createInvoiceForSubscription) | Struktur voll | Mandantenkontext entfernen, Company durch User ersetzen, Willkommens-Mail idempotent nur zur ersten Zahlung (Muster PR-GastroOS-#71) |
| BillingSyncCommand (app:billing-sync) | voll | Name app:billing:sync, ohne company-id-Option |
| Entitaeten Plan, Subscription, Invoice | Kernfelder | stark vereinfacht: keine addOns, keine Discounts, kein Export-Tracking, keine Suspension-Reminders |
| SubscriptionAccessSubscriber mit AllowWithoutSubscription | nein | Stattdessen PremiumService mit Feature-Gates; Free-Tier bleibt offen |
| Pricing- und AVV-Flow | teilweise | Kein AVV-Schritt (B2C, kein Betreiber-AVV gegen Endkunden); AGB- und Widerrufsannahme direkt im Checkout |
| MollieClientMock plus Testmuster | voll | Port in die YourTrip-Testsuite (SQLite in-memory) |
| Testmodus-Disziplin bis Gewerbe (M1/M2) | voll | MOLLIE_TESTMODE bis zur Livegang-Freigabe in Produktion auf true |

---

# 3. Tarifmodell und Feature-Gates mit Code-Anknüpfung

| Funktion | Free | Premium | Verankerung im Code |
|---|---|---|---|
| KI-Reiseentwuerfe | 10 je Tag je IP (bestehend) | 100 je Tag je Konto plus eigenes Tokenbudget | AiUsageGuard um per-User-Limit fuer Premium erweitern |
| Anonyme Planungssitzungen | 10 je Stunde je IP (bestehend, unveraendert) | unveraendert | keine Aenderung |
| Gespeicherte aktive Reisen | maximal 3 | unbegrenzt | TripController und TripRepository: Zaehlung aktiver Reisen vor Anlage |
| Travel Companion | 20 Fragen je Tag | unbegrenzt | CompanionController-Limit parameterisieren |
| PDF-Export der Reise | nicht verfuegbar | verfuegbar | neu: TripExportService (dompdf) plus Download-Route |
| Budget-Tracking | Basisanzeige | vollstaendig (Kategorien, Tagessummen) | bestehende Trip-Ansichten um Premium-Modul ergaenzen |
| Prioritaets-Support | Kontaktformular | bevorzugter E-Mail-Weg | reine Text- und Template-Sache |

Preiswerte kommen ausschliesslich aus Konfiguration (Env): PREMIUM_PRICE_MONTHLY_CENTS (Werkwert 399), PREMIUM_PRICE_ANNUAL_CENTS (Werkwert 3499), PREMIUM_FREE_MAX_TRIPS (Werkwert 3), PREMIUM_DAILY_AI_GENERATIONS (Werkwert 100). So bleibt die Preisfindung beim Betreiber ohne Codeaenderung.

---

# 4. Architektur und Datenmodell

## Neue Entitaeten

- Plan: key (monthly, annual), name, priceCents, intervalMonths, active, sortOrder. Werkwerte als Fixtures, Preise zur Laufzeit aus Env.
- Subscription: user, plan, status (pending, active, canceled, past_due), mollieCustomerId, mollieMandateId, mollieSubscriptionId, currentPeriodStart, nextBillingDate, cancelledAt, createdAt.
- Invoice: subscription, number (fortlaufend, eigene Sequenz wie GastroOS), amountCents, paymentId (Mollie), issuedAt, periodStart, periodEnd.
- User: zusaetzliches Feld mollieCustomerId (nullable).

## Komponenten

- MollieService (Port aus GastroOS): createPayment (sequenceType first), createMollieSubscription (nach erster Zahlung, Intervall aus Plan), cancelMollieSubscription (zum Laufzeitende), syncSubscription, handleWebhook (Zahlung ausschliesslich ueber die Mollie-API verifizieren, kein Vertrauen auf Webhook-Payload), handlePaidPayment (Idempotenz: Aktivierung nur einmal, Willkommens-Mail nur bei erster Zahlung, Beleg erzeugen), handleFailedPayment (Status past_due, Hinweismail an Nutzer, Alarm an Betreiber), advanceNextBillingDate, resolveDefaultMandateId.
- PremiumService: isPremiumActive(User) mit Restlaufzeitlogik (canceled behaelt Premium bis nextBillingDate), verfuegbare Gates alspraechbare Methoden.
- BillingWebhookController: POST /billing/webhook, oeffentlich, CSRF-frei, Rate-Limit, Antwort immer 200 nach Qeueuing im Worker? Nein: synchrone schlanke Verarbeitung ist ausreichend; bei Ausfaellen greift app:billing:sync als Sicherheitsnetz.
- PremiumController: /pricing (oeffentlich), POST /premium/checkout/{planKey} (nur eingeloggte), /premium/status, POST /premium/cancel (Kuendigungsbutton), /premium/invoices (Liste und Download).
- TripExportService: Reise als PDF (dompdf), Route GET /trip/{id}/export, nur fuer Besitzer mit aktivem Premium.
- BillingSyncCommand: app:billing:sync, taeglich (gleiche Ablaufplanung wie app:planning-sessions:purge).

## Migration und Fixtures

- Neue Doctrine-Migration (Version2026er Schema), Bestandsmigrationstest gegen das vorherige Release-Schema erweitern (Muster laeuft bereits im CI-Job postgres-integration).
- Fixtures erweitern (app:fixtures:load bleibt idempotent): zwei Plaene, ein Testnutzer mit Premium.

---

# 5. Zahlungs- und Kuendigungs-Flow

1. /pricing zeigt beide Laufzeiten mit Grundpreis, Jahresvergleichspreis, Kleinunternehmerhinweis (Paragraf 19 UStG) und Links auf Impressum, Datenschutzerklaerung, AGB, Widerrufsbelehrung.
2. Checkout (nur fuer eingeloggte Nutzer): Plansummary, Pflicht-Checkbox AGB und Widerrufsbelehrung, Pflicht-Checkbox Verlust des Widerrufsrechts bei sofortigem Vertragsbeginn (Paragraf 356 Abs. 5 BGB).
3. createPayment (erste Zahlung, sequenceType first, returnUrl auf /premium/status) und Redirect auf Mollie Hosted Checkout. Zahlungsmethoden im Profil auf mandatfaehige Verfahren beschraenken (Kreditkarte, SEPA-Lastschrift, iDEAL); PayPal unterstuetzt keine Mollie-Abonnements und bleibt fuer den Abo-Launch deaktiviert.
4. Rueckkehr auf /premium/status: neutraler Zustandstext, Aktivierung erfolgt ueber den Webhook.
5. Mollie-Webhook: handleWebhook laedt die Zahlung per API, prueft Betrag gegen Planpreis, aktiviert die Subscription einmalig, legt Mandat und Mollie-Subscription an, setzt nextBillingDate, versendet die Willkommens-Mail (idempotent) und erzeugt den ersten Beleg.
6. Folgezahlungen: Mollie bucht automatisch ab, Webhook verarbeitet sie mit advanceNextBillingDate und neuem Beleg (Muster createInvoiceForSubscription aus GastroOS). app:billing:sync korrigiert Abweichungen taeglich.
7. Kuendigung: Button im Konto (POST, CSRF), Bestaetigungsseite ohne Huerden, cancelMollieSubscription zum Laufzeitende, Status canceled mit Restlaufzeit, sofortige Bestaetigungsanzeige und Bestaetigungsmail. Premium bleibt bis nextBillingDate aktiv. Das erfuellt die Kündigungsbutton-Pflicht fuer Verbrauchervertraege (Gesetz fuer faire Verbrauchervertraege).

---

# 6. Rechtliche Pflichtangaben im Code (Endpruefung bleibt Betreiberaufgabe PB-H-3)

- Preisangabenverordnung: Monatspreis als Grundpreis, Jahrespreis mit monatlichem Vergleichsbetrag, Endpreise, kein Umsatzsteuerausweis, Paragraf-19-Hinweis.
- Beleg-PDF mit allen Pflichtangaben nach Paragraf 14 UStG: Namen und Anschriften beider Parteien, Steuernummer des Betreibers (Env-Parameter, Platzhalter verhindert Livegang solange ungesetzt), fortlaufende Belegnummer, Leistungsdatum und Leistungszeitraum, Betrag, Hinweis auf Steuerbefreiung nach Paragraf 19 UStG.
- Widerrufsbelehrung und Verlusthinweis im Checkout (beide Checkboxen Pflicht, serverseitig validiert, Formular-Tests).
- Datenschutzerklaerung um Zahlungsdatenverarbeitung bei Mollie ergaenzen (Zweck, Datenkategorien, Speicherdauer, AVV-Referenz auf Mollie-Vertragsbedingungen).
- AGB um das Premium-Modul ergaenzen (Laufzeit, Kuendigung, Aktivierung, Erstattungsgrundsatz: keine Rueckzahlung Teilzeitraegen bei sofortiger Aktivierung, dokumentiert und geprueft).

---

# 7. Sicherheit

- Webhook: oeffentliche Route ohne Sitzung; die Zahlung wird niemals aus dem Payload uebernommen, sondern ausschliesslich ueber die Mollie-API geladen und gegen den erwarteten Betrag und die erwartete Subscription geprueft (GastroOS-Muster). Idempotenz ueber paymentId und Subscription-Status; mehrfache Zustellung erzeugt genau eine Aktivierung und einen Beleg. Rate-Limit auf die Route; Logs ohne Zahlungszusatzdaten und ohne personenbezogene Zusatzangaben.
- Secrets: MOLLIE_API_KEY als einzelnes GitHub Secret (Ergaenzung der bestehenden deploy.yml-Sekrettabelle), MOLLIE_TESTMODE als Env mit Standard true, MOLLIE_WEBHOOK_DEFAULT_URI aus DEFAULT_URI. Preise und Limits als Env. Keine Secrets in Git oder Image (gilt wie bisher).
- Datenminimierung an Mollie: Name, E-Mail, userId als Metadatum; keine Reise- oder Planungsdaten.
- Testmodus-Disziplin: dev, test und CI immer Testmodus; Produktion bleibt bis zur Betreiber-Freigabe (PB-H-2) im Testmodus.

---

# 8. Arbeitspakete

Nummerierung PB-1 bis PB-9 (Premium Billing), sauber getrennt von den bestehenden AP-1 bis AP-12. Jedes Paket: ein Zweig, ein PR, CI-gruen (Composer-Audit, PHPStan Level 9, PHPUnit inklusive SQLite-Bestandsmigrationstest im CI-Job postgres-integration, E2E-Kompilierung).

- PB-1 Fundament: Pakete (mollie/mollie-api-php ^3.9, dompdf/dompdf ^3.1), Env-Parameter und Config, security.yaml-Routen (billing/webhook oeffentlich, premium-Bereich authentifiziert), Preisparameter. Annahme: CI gruen, keine neuen Advisories.
- PB-2 Datenmodell: Entitaeten Plan, Subscription, Invoice, User-Erweiterung, Migration, Fixtures, Bestandsmigrationstest erweitert. Annahme: Migration gegen leere und gegen Bestandsdatenbank gruen, schema validate gruen.
- PB-3 MollieService-Port: Service inklusive MollieClientMock-Port (createPayment, handleWebhook happy path, fehlgeschlagene Zahlung, Idempotenz, advanceNextBillingDate, Mandatsaufloesung). Annahme: Unit-Tests gruen, Service kennt keinen Mandantenkontext.
- PB-4 Tarif- und Checkout-Seiten: /pricing, Checkout mit beiden Pflicht-Checkboxen, /premium/status, Templates im bestehenden CSS-Stil (kein Tailwind-Sprung), Preislogik nur aus Env. Annahme: Functional-Tests (Gast-Redirect, Checkbox-Pflicht, Preisausgabe), Twig lint, PHPStan.
- PB-5 Webhook und Aktivierung: BillingWebhookController, handlePaidPayment mit Willkommens-Mail und erstem Beleg, handleFailedPayment mit Nutzer- und Betreiber-Hinweis. Annahme: Functional-Tests mit gemocktem Mollie-Client; doppelte Webhook-Zustellung aktiviert genau einmal.
- PB-6 Feature-Gates: PremiumService, AiUsageGuard-Erweiterung (per-User-Premium-Limit), Free-Tier-Reiselimit, Companion-Limit, Budget-Vollansicht, TripExportService mit PDF-Route. Annahme: je Gate ein Functional-Test mit Free blockiert und Premium erlaubt; alle Bestandstests bleiben gruen (Limits in Tests per Env steuerbar).
- PB-7 Kuendigung und Belege: /premium/cancel mit Bestaetigung und Restlaufzeit, Belegliste, Beleg-PDF (dompdf) mit Pflichtangaben und fortlaufender Nummer. Annahme: Functional-Tests fuer Kuendigung, Restlaufzeit, PDF-Inhaltsschluessel (Steuernummer-Platzhalter).
- PB-8 Synchronisation und Betrieb: app:billing:sync, Ablaufplan-Einbindung (Muster planning-sessions-purge), Ueberwachungspunkt Billing in docs/MONITORING.md, Abhaengigkeitsdoku ergaenzen. Annahme: Command-Test gruen, Doku aktualisiert.
- PB-9 E2E und Release-Abnahme: E2E fuer /pricing und Checkout-Pflichtfelder (Mollie-Aufrufe gemockt), README ergaenzen, Release-Readiness-Audit um Abschnitt Premium erweitern (GO-Kriterien). Annahme: CI komplett gruen; manuelle Kernwege gemaess H-6-Erweiterung dokumentiert.

Kritischer Pfad: PB-1, PB-2, PB-3, PB-5, dann PB-4 und PB-6 parallel, PB-7, PB-8, PB-9 abschliessend. Geschaetzter Aufwand: 6 bis 9 Coding-Agent-Arbeitstage.

---

# 9. Betreiber-Aufgaben (nicht automatisierbar)

- PB-H-1: Eigenes Mollie-Website-Profil fuer yourtrip.eu im bestehenden Mollie-Konto anlegen, API-Key als GitHub Secret hinterlegen.
- PB-H-2: Vollstaendiger Probeablauf im Testmodus (Testzahlung, Webhook, Beleg, Kuendigung). Livegang-Freigabe erst nach Gewerbeanmeldung und Steuernummer, gekoppelt an den GastroOS-Fahrplan M1/M2.
- PB-H-3: Rechtstexte-Erweiterung fachkundig pruefen lassen (AGB-Premium, Widerruf, DSE-Zahlungsdaten, Preisangaben, Belegpflichtangaben). Erweitert H-3.
- PB-H-4: Preise final festlegen und Env-Werte setzen; Steuernummer bei Produktionsreife setzen (Platzhalter verhindert Livegang).
- PB-H-5: deploy.yml-Secrets ergaenzen (MOLLIE_API_KEY), taeglichen billing-sync im Serverbetrieb einplanen. Status: umgesetzt – die deploy.yml-Secrettabelle enthaelt MOLLIE_API_KEY; der taegliche billing-sync laeuft automatisch ueber den Scheduler-Container (compose-Service `scheduler`, `docker/scheduler/scheduler.sh`: stuendlich `app:planning-sessions:purge`, taeglich `app:ai-usage:purge`, `app:affiliate:link-check --limit=50` und `app:billing:sync`). Verbleibend: Produktiv-API-Key als GitHub Secret setzen (siehe PB-H-1).
- PB-H-6: GO-Entscheidung nach Checkliste: Testkauf, Doppel-Webhook, Beleginhalt, Kuendigung mit Restlaufzeit, failed-Zahlung, Logs ohne Ueberschuesse.

---

# 10. Abnahme- und Rollout-Reihenfolge

1. PB-1 bis PB-9 im Testmodus vollstaendig, CI gruen.
2. Interne Beta: Testmodus-Zahlungen mit echtem Mollie-Testkonto, alle Kernwege manuell nach H-6-Muster.
3. Rechtliche Endpruefung (PB-H-3) abgeschlossen, keine Platzhalter live.
4. Gewerbeanmeldung und Steuernummer liegen vor.
5. Livegang: MOLLIE_TESTMODE auf false, ein realer Probe-Kauf und sofortige Kuendigung, Belegpruefung, Beobachtung von Webhook und billing-sync ueber 48 Stunden.
