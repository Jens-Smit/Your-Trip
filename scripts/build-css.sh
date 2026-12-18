#!/usr/bin/env bash
# Baut public/css/app.css aus assets/tailwind/source.css mit der
# Tailwind-CSS-v4-Standalone-CLI (kein Node/npm noetig).
# Download: https://github.com/tailwindlabs/tailwindcss/releases/latest
set -euo pipefail

cd "$(dirname "$0")/.."
CLI="${TAILWIND_CLI:-tailwindcss}"
if ! command -v "$CLI" >/dev/null 2>&1; then
    echo "Tailwind-CLI nicht gefunden: \$TAILWIND_CSS setzen oder 'tailwindcss' im PATH." >&2
    exit 1
fi

"$CLI" --input assets/tailwind/source.css --output public/css/app.css --minify
echo "public/css/app.css gebaut."
