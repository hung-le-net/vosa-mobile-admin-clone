#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Ensure .env exists for local Docker execution
if [ ! -f .env ] && [ -f .env.example ]; then
  cp .env.example .env
fi

# Ensure writable Laravel runtime directories across both host user and www-data
mkdir -p storage/framework/cache/data \
         storage/framework/sessions \
         storage/framework/views \
         storage/logs \
         bootstrap/cache
touch storage/logs/laravel.log || true
chmod -R a+rwX storage bootstrap/cache || true

# Install PHP dependencies if vendor/ is absent (fresh git clone)
if [ ! -f vendor/autoload.php ]; then
  echo "[vosa-backend] Installing Composer dependencies..."
  composer install --no-interaction --prefer-dist --optimize-autoloader
fi

# Wait until MySQL accepts PDO connections
echo "[vosa-backend] Waiting for MySQL (${DB_HOST:-db}:${DB_PORT:-3306})..."
for i in $(seq 1 60); do
  if php -r '
    $dsn = "mysql:host=" . (getenv("DB_HOST") ?: "db") . ";port=" . (getenv("DB_PORT") ?: "3306") . ";dbname=" . (getenv("DB_DATABASE") ?: "vosa");
    try {
      new PDO($dsn, getenv("DB_USERNAME") ?: "root", getenv("DB_PASSWORD") ?: "secret", [PDO::ATTR_TIMEOUT => 2]);
      exit(0);
    } catch (Throwable $e) {
      exit(1);
    }
  ' >/dev/null 2>&1; then
    echo "[vosa-backend] MySQL is ready."
    break
  fi
  if [ "$i" -eq 60 ]; then
    echo "[vosa-backend] Timed out waiting for MySQL." >&2
    exit 1
  fi
  sleep 2
done

# Run database migrations idempotently
echo "[vosa-backend] Running migrations..."
php artisan migrate --force

# Seed initial development dataset only when users table is empty
USER_COUNT=$(php -r '
  $dsn = "mysql:host=" . (getenv("DB_HOST") ?: "db") . ";port=" . (getenv("DB_PORT") ?: "3306") . ";dbname=" . (getenv("DB_DATABASE") ?: "vosa");
  try {
    $pdo = new PDO($dsn, getenv("DB_USERNAME") ?: "root", getenv("DB_PASSWORD") ?: "secret");
    $count = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    echo $count;
  } catch (Throwable $e) {
    echo "-1";
  }
')

if [ "$USER_COUNT" = "0" ]; then
  echo "[vosa-backend] Empty database detected — seeding development data..."
  php artisan db:seed --force
else
  echo "[vosa-backend] Database already seeded (users=${USER_COUNT}). Skipping seed."
fi

php artisan config:clear >/dev/null 2>&1 || true
php artisan route:clear >/dev/null 2>&1 || true

echo "[vosa-backend] Starting PHP-FPM..."
exec "$@"

