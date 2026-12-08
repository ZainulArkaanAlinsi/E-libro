#!/bin/sh
set -e

php artisan storage:link || true
php artisan migrate --force
# Seeder membaca ADMIN_EMAIL/ADMIN_PASSWORD lewat env(), jadi jalankan sebelum config:cache.
php artisan db:seed --force

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Isi/lengkapi katalog dari Open Library bila database kosong atau masih ada
# buku hasil import yang belum berkategori (mis. import terpotong saat redeploy).
# Berjalan di background agar server langsung menerima request; import idempoten
# sehingga aman dilanjutkan di boot berikutnya.
PENDING=$(php artisan tinker --execute='echo App\Models\Book::count() === 0 || App\Models\Book::whereNull("category_id")->where("image", "like", "https://covers.openlibrary.org/%")->exists() ? 1 : 0;')
if [ "$PENDING" = "1" ]; then
    (php artisan books:import --limit=30 || echo "Book import failed, continuing") &
fi

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
