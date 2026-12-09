#!/usr/bin/env bash
set -euo pipefail

# 1. Sesuaikan port Apache secara dinamis mengikuti variabel PORT dari Railway
PORT="${PORT:-8080}"
sed -i "s/Listen [0-9]\+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]\+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# 2. Pastikan direktori runtime & izin tulis www-data tersedia
mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# 3. Optimasi cache Laravel untuk produksi
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 4. Jalankan migrasi database otomatis (dengan retry singkat jika MySQL baru menyala)
echo "Menjalankan migrasi database..."
for attempt in 1 2 3 4 5; do
    if php artisan migrate --force --no-interaction; then
        echo "Migrasi selesai."
        break
    fi

    if [ "$attempt" -eq 5 ]; then
        echo "Migrasi gagal setelah 5 percobaan."
        exit 1
    fi

    echo "Menunggu MySQL siap (percobaan ${attempt}/5)..."
    sleep 3
done

# 5. Jalankan seeder akun demo hanya jika RUN_DEMO_SEED=true di Railway Variables
if [ "${RUN_DEMO_SEED:-false}" = "true" ]; then
    echo "Menjalankan seeder akun demo..."
    php artisan db:seed --class=PosUangSakuSeeder --force --no-interaction
    echo "Seeder akun demo selesai."
fi

# 6. Jalankan Apache sebagai proses utama container
exec apache2-foreground