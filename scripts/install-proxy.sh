#!/bin/sh
# Idempotentes Installieren des nginx-Reverse-Proxy-vHosts fuer your-trip.eu.
# Leitet HTTPS (443) und HTTP (80) auf die YourTrip-App unter 127.0.0.1:18080 weiter.
# Zertifikat: snakeoil falls vorhanden, sonst selbstsignierter Platzhalter.
# Aufruf auf dem VPS mit sudo:  sudo -n sh install-proxy.sh
set -eu

CONF_NAME=your-trip.eu
BACKEND=http://127.0.0.1:18080

if [ -d /etc/nginx/sites-available ]; then
    DEST=/etc/nginx/sites-available/$CONF_NAME
    ln -sf "$DEST" /etc/nginx/sites-enabled/$CONF_NAME
elif [ -d /etc/nginx/conf.d ]; then
    DEST=/etc/nginx/conf.d/$CONF_NAME.conf
else
    echo "Kein nginx-Konfigurationsverzeichnis gefunden" >&2
    exit 1
fi

if [ -f /etc/ssl/certs/ssl-cert-snakeoil.pem ] && [ -f /etc/ssl/private/ssl-cert-snakeoil.key ]; then
    CERT=/etc/ssl/certs/ssl-cert-snakeoil.pem
    KEY=/etc/ssl/private/ssl-cert-snakeoil.key
else
    mkdir -p /etc/nginx/ssl
    openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
        -keyout /etc/nginx/ssl/$CONF_NAME.key \
        -out /etc/nginx/ssl/$CONF_NAME.crt \
        -subj "/CN=$CONF_NAME" 2>/dev/null
    CERT=/etc/nginx/ssl/$CONF_NAME.crt
    KEY=/etc/nginx/ssl/$CONF_NAME.key
fi

cat > "$DEST" <<EOF
server {
    listen 80;
    listen 443 ssl;
    server_name $CONF_NAME www.$CONF_NAME;

    ssl_certificate $CERT;
    ssl_certificate_key $KEY;

    location / {
        proxy_pass $BACKEND;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
    }
}
EOF

nginx -t
systemctl reload nginx 2>/dev/null || service nginx reload
echo "Reverse Proxy fuer $CONF_NAME -> $BACKEND installiert und nginx neu geladen"
