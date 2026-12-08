#!/bin/sh
set -e

php artisan storage:link || true
php artisan migrate --force
# Seeder membaca ADMIN_EMAIL/ADMIN_PASSWORD lewat env(), jadi jalankan sebelum config:cache.
php artisan db:seed --force

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Isi/lengkapi katalog dari Open Library bila database kosong atau belum punya
# kategori (deploy pertama versi katalog publik). Berjalan di background agar
# server langsung menerima request; import aman diulang (idempoten).
if [ "$(php artisan tinker --execute='echo App\Models\Category::count();')" = "0" ]; then
    (php artisan books:import --limit=30 || echo "Book import failed, continuing") &
fi

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
