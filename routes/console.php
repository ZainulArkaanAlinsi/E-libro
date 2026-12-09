<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Reservasi yang lewat masa simpan juga digugurkan saat halaman terkait dibuka;
// jadwal ini menjaganya tetap rapi bila scheduler dijalankan.
Artisan::command('library:expire-holds', function (\App\Services\Circulation $circulation) {
    $this->info('Expired holds: '.$circulation->expireHolds());
})->purpose('Expire reservations whose pickup window has passed');

\Illuminate\Support\Facades\Schedule::command('library:expire-holds')->hourly();

// Pengingat juga dikirim saat anggota membuka situs (lihat SendDueReminders).
Artisan::command('library:send-due-reminders', function (\App\Services\Circulation $circulation) {
    $this->info('Reminders sent: '.$circulation->sendDueReminders());
})->purpose('Notify members whose loans are due today or tomorrow');

\Illuminate\Support\Facades\Schedule::command('library:send-due-reminders')->dailyAt('08:00')->timezone(config('library.timezone'));
