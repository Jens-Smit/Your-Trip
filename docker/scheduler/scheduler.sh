#!/bin/sh
# Zeitgesteuerte Aufgaben fuer YourTrip (PB-H-5, PB-8, AP-7, AP-8).
# Bewusst als POSIX-sh-Schleife im vorhandenen PHP-Image: kein zusaetzliches
# cron-Paket, kein neuer Imageinhalt, gleiche Umgebung wie App und Worker.
# Takt: stuendlich abgelaufene Planungssitzungen bereinigen; alle 24 Stunden
# KI-Nutzungsdaten loeschen, Affiliate-Links pruefen und Billing-Sync laufen
# lassen. Fehlgeschlagene Einzellaeufe werden geloggt und im naechsten Takt
# erneut versucht.

set -u

TICKS=24

echo "[scheduler] started (hourly: planning-sessions:purge; daily: ai-usage:purge, affiliate:link-check, billing:sync)"

while true; do
    php bin/console app:planning-sessions:purge || true

    if [ "$TICKS" -ge 24 ]; then
        TICKS=0
        php bin/console app:ai-usage:purge || true
        php bin/console app:affiliate:link-check --limit=50 || true
        php bin/console app:billing:sync || true
    fi

    TICKS=$((TICKS + 1))
    sleep 3600
done
