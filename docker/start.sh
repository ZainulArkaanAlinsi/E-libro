#!/bin/sh
set -e

php artisan storage:link || true
php artisan migrate --force
# Seeder membaca ADMIN_EMAIL/ADMIN_PASSWORD lewat env(), jadi jalankan sebelum config:cache.
php artisan db:seed --force

# Isi katalog dari Open Library saat database masih kosong.
if [ "$(php artisan tinker --execute='echo App\Models\Book::count();')" = "0" ]; then
    php artisan books:import --limit=30 || echo "Book import failed, continuing"
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
