#!/bin/sh
set -e

if [ "${1:-web}" = "web" ]; then
    php-fpm --daemonize
    exec nginx -g 'daemon off;'
fi

exec "$@"
