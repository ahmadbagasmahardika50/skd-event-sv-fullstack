#!/bin/sh
set -e

if [ -n "$DATABASE_URL" ] || [ -n "$POSTGRES_URL" ]; then
  export DB_CONNECTION="${DB_CONNECTION:-pgsql}"
  export DB_URL="${DB_URL:-${DATABASE_URL:-$POSTGRES_URL}}"
fi

if [ -z "$APP_KEY" ]; then
  export APP_KEY="base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA="
fi

php artisan storage:link --force >/dev/null 2>&1 || true

if [ "$DB_CONNECTION" = "pgsql" ] || [ "$DB_CONNECTION" = "mysql" ] || [ -n "$DB_URL" ]; then
  MIGRATE_URL="${DATABASE_URL_UNPOOLED:-$DB_URL}"
  DB_URL="$MIGRATE_URL" php artisan migrate --force
  DB_URL="$MIGRATE_URL" php artisan db:seed --class=StudyProgramSeeder --force

  USER_COUNT=$(DB_URL="$MIGRATE_URL" php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::withTrashed()->count();")
  if [ "$USER_COUNT" = "0" ]; then
    DB_URL="$MIGRATE_URL" php artisan db:seed --class=UserSeeder --force
    DB_URL="$MIGRATE_URL" php artisan db:seed --class=DemoEventSeeder --force
  fi
fi

php artisan config:clear >/dev/null 2>&1 || true
php artisan route:clear >/dev/null 2>&1 || true

PORT_TO_USE="${PORT:-8000}"
exec frankenphp php-server --listen ":${PORT_TO_USE}" --root /app/public
