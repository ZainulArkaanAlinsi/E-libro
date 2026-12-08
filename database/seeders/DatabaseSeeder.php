<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Aman dijalankan berulang (idempotent). Di production, admin hanya dibuat
     * bila ADMIN_EMAIL dan ADMIN_PASSWORD di-set, dan buku dummy tidak dibuat
     * (pakai `php artisan books:import`).
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', app()->isProduction() ? null : 'arkaan@admin.com');
        $password = env('ADMIN_PASSWORD', app()->isProduction() ? null : '12345678');

        if ($email && $password) {
            User::firstOrCreate(
                ['email' => $email],
                ['name' => 'Adminnya', 'password' => $password, 'role' => 'admin'],
            );
        }

        if (! app()->isProduction()) {
            $this->call(BookSeeder::class);
        }
    }
}
