#!/bin/bash
set -e

# ─────────────────────────────────────────────────────────────
# FoodHouse Entrypoint
# Runs before Apache starts: injects env vars into PHP config
# ─────────────────────────────────────────────────────────────

echo "==> Starting FoodHouse Restaurant..."

# Render provides PORT env var; Apache listens on 80 by default
# but we need to make it listen on $PORT if set
if [ -n "$PORT" ] && [ "$PORT" != "80" ]; then
    echo "==> Configuring Apache to listen on PORT=$PORT"
    sed -i "s/Listen 80/Listen $PORT/" /etc/apache2/ports.conf
    sed -i "s/:80>/:$PORT>/" /etc/apache2/sites-available/000-default.conf
fi

# Create upload directory if it doesn't exist
mkdir -p /var/www/html/assets/images/menu
chown -R www-data:www-data /var/www/html/assets/images/menu
chmod 755 /var/www/html/assets/images/menu

echo "==> Environment:"
echo "    SITE_URL   = ${SITE_URL:-not set}"
echo "    DB_HOST    = ${DB_HOST:-not set}"
echo "    DB_NAME    = ${DB_NAME:-not set}"
echo "    DB_USER    = ${DB_USER:-not set}"

# Test DB connection (optional, soft-fail)
if command -v php &> /dev/null; then
    php -r "
    try {
        \$dsn = 'mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: 3306) . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4';
        \$pdo = new PDO(\$dsn, getenv('DB_USER'), getenv('DB_PASS') ?: getenv('DB_PASSWORD'));
        echo '==> DB connection: OK\n';
    } catch (Exception \$e) {
        echo '==> DB connection: WARNING - ' . \$e->getMessage() . '\n';
    }
    " 2>/dev/null || true
fi

echo "==> Launching Apache..."
exec "$@"
