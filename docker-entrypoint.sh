#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Auto-import database.sql + 187 Tunisian doctors on first boot (if DB is empty)
php /var/www/html/config/auto_seed.php || true

exec apache2-foreground
