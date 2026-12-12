#!/bin/sh
set -eu

: "${PORT:=8080}"
case "$PORT" in
    ''|*[!0-9]*)
        echo "PORT must be a number." >&2
        exit 1
        ;;
esac
if [ "$PORT" -lt 1 ] || [ "$PORT" -gt 65535 ]; then
    echo "PORT must be between 1 and 65535." >&2
    exit 1
fi

DATA_DIR=/var/www/html/data
STORE_FILE="$DATA_DIR/store.json"
mkdir -p "$DATA_DIR"
if [ ! -f "$STORE_FILE" ]; then
    php /usr/local/lib/capstonesystem-init-store.php "$STORE_FILE"
fi
chown -R www-data:www-data "$DATA_DIR"
chmod 0750 "$DATA_DIR"
chmod 0640 "$STORE_FILE"

sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \\*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
