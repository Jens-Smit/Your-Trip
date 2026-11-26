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
