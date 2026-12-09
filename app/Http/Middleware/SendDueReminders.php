<?php

namespace App\Http\Middleware;

use App\Services\Circulation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tanpa cron di hosting gratis, pengingat tenggat dikirim saat anggota membuka
 * situs, paling sering sekali per jam per anggota. Jadwal harian tetap ada.
 */
class SendDueReminders
{
    public function __construct(private Circulation $circulation)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ! $user->isAdmin() && Cache::add('due-reminders:'.$user->id, true, now()->addHour())) {
            $this->circulation->sendDueReminders($user->id);
        }

        return $next($request);
    }
}
