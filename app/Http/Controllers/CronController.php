<?php

namespace App\Http\Controllers;

use App\Services\Circulation;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * Pemicu tugas harian dari luar (GitHub Actions), karena Render gratis tidak
 * menjalankan scheduler. Tanpa rahasia: tugasnya idempoten dan dikunci global
 * agar hanya berjalan sekali per 30 menit, sekeras apa pun endpoint ini dipanggil.
 */
class CronController extends Controller
{
    public function daily(Circulation $circulation): JsonResponse
    {
        if (! Cache::add('cron:daily', true, now()->addMinutes(30))) {
            return response()->json(['ran' => false, 'reason' => 'ran recently']);
        }

        return response()->json([
            'ran' => true,
            'expired_holds' => $circulation->expireHolds(),
            'reminders_sent' => $circulation->sendDueReminders(),
        ]);
    }
}
