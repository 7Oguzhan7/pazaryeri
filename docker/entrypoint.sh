#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-8080}"

# Apache'yi Render'ın atadığı porta bağla
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

cd /var/www/html

# Render'ın generateValue ile ürettiği APP_KEY base64: (32 byte) formatında değilse geçerli Laravel AES-256-CBC anahtarına dönüştür
APP_KEY=$(php -r '
$raw = getenv("APP_KEY") ?: "";
if (str_starts_with($raw, "base64:")) {
    $decoded = base64_decode(substr($raw, 7), true);
    if ($decoded !== false && strlen($decoded) === 32) {
        echo $raw;
        exit(0);
    }
}
if (strlen($raw) === 32) {
    echo $raw;
    exit(0);
}
echo "base64:" . base64_encode(hash("sha256", $raw !== "" ? $raw : "tiklaal-pazaryeri-render-key", true));
')
export APP_KEY

# Render'ın otomatik dış adresini APP_URL olarak kullan
if [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="${RENDER_EXTERNAL_URL}"
fi

# SQLite kullanılıyorsa veritabanı dosyasını oluştur
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_FILE")"
    touch "$DB_FILE"
    chown www-data:www-data "$DB_FILE"
fi

# Storage linki oluştur
php artisan storage:link --force || true

# Migration çalıştır
php artisan migrate --force

# İlk açılışta veritabanı boşsa demo verilerini yükle
USER_COUNT=$(php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo App\Models\User::count();
' 2>/dev/null || echo "0")

if [ "$USER_COUNT" = "0" ]; then
    php artisan db:seed --force
fi

# Production önbellekleri (APP_KEY ve APP_URL normalize edildikten sonra)
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache database

exec apache2-foreground
