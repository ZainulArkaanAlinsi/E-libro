<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination::elibro');
        Paginator::defaultSimpleView('pagination::elibro');

        // Antarmuka berbahasa Indonesia (tanggal & "2 hari lalu").
        Carbon::setLocale('id');

        // Waktu disimpan dalam UTC; tampilkan dalam zona waktu perpustakaan (WIB).
        Carbon::macro('libraryTime', function () {
            /** @var Carbon $this */
            return $this->copy()->setTimezone(config('library.timezone'));
        });

        // Di belakang proxy TLS (Render), pastikan URL kanonis & sitemap memakai https.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
