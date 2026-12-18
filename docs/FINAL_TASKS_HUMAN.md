# Finaler Aufgabenplan – Betreiber (Hume)

**Stand:** 2026-11-28 · **Verbindliche Grundlage:** [Implementierungsauftrag](IMPLEMENTIERUNGSAUFTRAG.md), Abschnitte 9, 10 und 18.

Diese Aufgaben kann und darf kein AI-Agent erledigen. Registrierung, Vertragsannahme, Identitäts- und Unternehmensprüfung, Freigaben, Zugangsdaten, Produktionsgeheimnisse und die Livegang-Entscheidung liegen ausschließlich beim Betreiber. YourTrip unterstützt den Prozess, ersetzt ihn aber nicht. Ein Partner gilt erst mit Status `active` als beworben: nach vollständiger Konfiguration, erzeugtem und vom Betreiber bestätigtem Testlink.

Die technische Arbeitsliste des Coding-Agenten liegt in [AI_AGENT_TASKPLAN.md](AI_AGENT_TASKPLAN.md).

## H-1 Travelpayouts-Onboarding (priorisiert)

- [ ] Offizielle Registrierungsseite öffnen: https://www.travelpayouts.com/ (Registrierungslink und Checkliste auch im Admin-Bereich `/admin/affiliate`).
- [ ] Konto registrieren, Vertragsbedingungen akzeptieren, Profil (Website, Traffic, Markt) vollständig ausfüllen.
- [ ] Freigabe abwarten, falls erforderlich. Status in YourTrip führen: `registration_started` → `pending_approval` → `approved` (jeweils manuell setzen).
- [ ] Projekt (Traffic Source) im Travelpayouts-Konto anlegen; mindestens eine Marke verbinden (z. B. Unterkunft oder Flug).
- [ ] API-Token aus dem Profil (Tab „API token") kopieren.
- [ ] In YourTrip eintragen: Partner-ID (Marker), Projekt-ID (trs), API-Token (wird verschlüsselt gespeichert), Test-Ziel-URL.
- [ ] Verbindungstest starten, Testlink erzeugen, Link im Browser prüfen und in YourTrip bestätigen.
- [ ] Partner auf `active` setzen. Erst ab jetzt werden Angebote mit Tracking-Link veröffentlicht.

## H-2 Folgepartner (nach Priorisierung: Unterkunft und Aktivität, danach weitere)

- [ ] Booking.com: Registrierung über das laut offizieller Seite angegebene Netzwerk (derzeit CJ; Marktverfügbarkeit vor Anmeldung prüfen), danach die Netzwerk-Linkwerkzeuge nutzen und Links im manuellen Modus hinterlegen.
- [ ] GetYourGuide: Anmeldung über https://partner.getyourguide.com/; nach Freigabe die aktuellen Linkwerkzeuge verifizieren und dem Adapter-Bau zustimmen (Grundlage für AP-8).
- [ ] Optional später: Expedia Group Travel Creator, Lufthansa (Awin/CJ/Tradedoubler), Auto Europe, World Nomads (CJ), AXA Schengen (Tradedoubler).
- [ ] Je Partner Bedingungen, Cookie-Dauern, Provisionssätze und Sub-ID-Regeln im Partnerkonto prüfen und in der Partnerdokumentation nachpflegen.

## H-3 Rechtliches vor Livegang

- [ ] Impressumsangaben (Firmierung, Anschrift, Kontakt, USt-IdNr., gegebenenfalls Registereintrag und Aufsichtsbehörde) für die Rechtsseite liefern.
- [ ] Kontaktweg für Datenschutzanfragen einrichten und veröffentlichen.
- [ ] Rechtstexte fachkundig prüfen lassen (Datenschutzerklärung, Impressum, Affiliate-Kennzeichnung, Cookie-Konzept).
- [ ] Freigabe: Zum Livegang-Zeitpunkt dürfen keine Platzhalter mehr auf den öffentlichen Rechtsseiten stehen.

## H-4 Produktionsentscheidungen und Geheimnisse

- [ ] Ersten Admin einrichten: Der Deployment-Workflow (deploy.yml) vergibt
      ROLE_ADMIN nach den Migrationen automatisch an das bestehende Konto
      `j.smit@hotmail.de` (idempotent; Warnung im Deploy-Log, falls das Konto
      fehlt). Registrierung und E-Mail-Bestaetigung des Kontos bleiben
      Betreiber-Aufgaben. Der manuelle Befehl
      `docker compose exec -T php php bin/console app:user:promote '<email>'`
      bleibt als Fallback. Nach dem Deploy `/admin/logs` im Browser pruefen.
      Passwort und Zugangsdaten weder an den AI-Agenten geben noch ins
      Repository committen.

- [x] DNS bei IONOS geklaert: Die Apex-Domain `your-trip.eu` hat einen A-Record
      auf den VPS, `www.your-trip.eu` bewusst nicht. Der Traefik-Router in
      `compose.yaml` bedient deshalb nur noch `Host(`your-trip.eu`)` und fordert
      das Letsencrypt-Zertifikat nur noch fuer die Apex-Domain an (vorher schlug
      die Ausstellung fehl, weil die Challenge fuer `www` ohne DNS-Eintrag nicht
      bestehen konnte). Der 301-Redirect von `www` auf die Apex-Domain ist
      entfallen. Falls `www` spaeter dazukommen soll: CNAME `www` -> `your-trip.eu`
      anlegen und den Host plus Redirect im Router wieder ergaenzen.
- [ ] `DEFAULT_URI` als `https://your-trip.eu` (Apex, kanonischer Host) als
      Deployment-Umgebung hinterlegen; App-URLs, Canonical-Links und Belege nutzen
      diesen Wert.
- [ ] Hosting-Umgebung und Domain festlegen; `APP_ENV=prod` und `APP_DEBUG=0` setzen.
- [ ] Secrets erzeugen und ausschließlich als Deployment-Umgebung injizieren: `APP_SECRET`, `DATABASE_URL`, `MESSENGER_TRANSPORT_DSN`, `OPENAI_API_KEY`, `DEFAULT_URI`, `AFFILIATE_ENCRYPTION_KEY` (Base64 aus 32 Zufallsbytes).
- [ ] Mailer-Dienst fuer die Konto-Funktionen waehlen und als einzelne GitHub
      Secrets hinterlegen: `MAILER_HOST`, `MAILER_PORT`, `MAILER_USER`,
      `MAILER_PASSWORD`, `MAILER_FROM` (der Deployment-Workflow setzt
      `MAILER_DSN` daraus URL-encoded zusammen, Voraussetzung fuer AP-6).
- [ ] Schlüsselmanagement für `AFFILIATE_ENCRYPTION_KEY` dokumentieren (Rotation erfordert erneutes Speichern der Partner-Secrets).

## H-5 Betriebsabnahme

- [ ] Produktion deployen (Compose: App, Datenbank, Worker); Health-Checks `/health` und `/health/ready` müssen grün sein.
- [ ] Datenbank-Backup einrichten und einen echten Restore-Test in einer getrennten Umgebung durchführen und dokumentieren.
- [ ] Monitoring/Fehlertracking aufschalten (z. B. GlitchTip); Alarmierung prüfen.
- [ ] Messenger-Worker beobachten: Queue-Länge, Fehler im `failed`-Transport, Neustart-Verhalten bei Deployments.

## H-6 Release-Abnahme und GO-Entscheidung

- [ ] Release-Checkliste (Audit, Abschnitt 8) Punkt für Punkt abnehmen; offene P0-Punkte bedeuten NO-GO.
- [ ] Manuelle Kernwege testen: Registrierung/Login, Reise planen, speichern, bearbeiten, Companion, Affiliate-Klick mit gültigem Tracking, pausierte Partner nicht sichtbar.
- [ ] Partner-Testlinks mit echten Zielseiten validieren (keine Testbuchungen auslösen).
- [ ] Release-Empfehlung treffen: `GO`, `GO mit Einschränkungen` oder `NO-GO`; Ergebnis im Audit (Abschnitt 9) dokumentieren.

## H-7 Laufender Betrieb

- [ ] Partner-Konditionen, Markenverfügbarkeit und API-Limits regelmäßig im Partnerkonto prüfen.
- [ ] Conversion-Report-Zugang und Nutzungsbedingungen je Programm klären (Grundlage für den Conversion-Import in AP-8).
- [ ] Feed-Freigaben für Angebotsimporte erteilen.
- [ ] Datenanfragen (Auskunft, Löschung) über den veröffentlichten Kontaktweg bearbeiten.
- [ ] Zertifikate, Domains und Backups termingerecht verlängern und prüfen.
