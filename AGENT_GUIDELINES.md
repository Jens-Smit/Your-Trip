# Regeln für Coding-Agenten

Verbindlich (Entwicklungsplan, Abschnitt 20):

1. Vor größeren Änderungen diesen Plan, ARCHITECTURE.md und feature-status.md lesen.
2. Keine neuen Pakete ohne Begründung und Kompatibilitätsprüfung.
3. Keine Microservices; modularer Monolith bleibt.
4. Keine Geschäftslogik in Twig oder JavaScript.
5. Controller schlank halten; Logik in Services/Handler.
6. Externe APIs nur über Adapter/Ports (wie `src/AI`).
7. KI-Ausgaben immer strukturell validieren (`AiTripDraftGenerator`).
8. Keine erfundenen Daten als Fakten speichern oder darstellen.
9. Nutzeränderungen an Reisen nur nach expliziter Bestätigung.
10. Jede Funktion erhält Tests (Unit + Funktional).
11. Berechtigungen (`TripVoter`) und Datenschutz bei jeder Änderung beachten.
12. Entity-Änderungen erfordern Doctrine-Migrationen.
13. Vor Abschluss: `vendor/bin/phpunit`, `vendor/bin/phpstan analyse`.
14. Doku und `feature-status.md` aktualisieren.
15. Keine bestehenden Funktionen ohne dokumentierte Migration entfernen.
16. Verbindliche Arbeitslisten sind der Implementierungsauftrag (`docs/IMPLEMENTIERUNGSAUFTRAG.md`) und der AI-Agent-Aufgabenplan (`docs/AI_AGENT_TASKPLAN.md`); ein Arbeitspaket pro Auftrag, P0 vor P1 vor P2.
17. Keine erfundenen API-Endpunkte, -Felder, Partner-IDs, Provisionssätze oder Tracking-Parameter; nur offizielle, verifizierte Partnerdokumentation.
18. Keine automatisierte Partner-Anmeldung, kein Scraping von Partnerportalen, keine Nutzung nicht dokumentierter Endpunkte, keine Umgehung von Freigaben.
19. Partner-Credentials nur verschlüsselt (`SecretCipher`, `AFFILIATE_ENCRYPTION_KEY`); niemals in Logs, Twig, JSON-Responses oder Exceptions.
20. Ein Partner wird niemals eigenständig als aktiv markiert; Aktivierung nur nach Bestätigung des Testlinks durch den Betreiber.
21. Migrationen gegen leere und bestehende Datenbank testen; keine destruktive Migration ohne Backup-/Rollback-Plan.
22. Aufgaben aus `docs/FINAL_TASKS_HUMAN.md` (Registrierung, Freigaben, Zugangsdaten, Geheimnisse, Release-GO) niemals automatisieren oder simulieren.
23. Nach jedem Arbeitspaket Abschlussbericht nach Abschnitt 23 des Implementierungsauftrags; keine ungetesteten Live-Behauptungen.
