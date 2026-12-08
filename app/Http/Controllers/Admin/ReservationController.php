<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\Circulation;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function index(Request $request, Circulation $circulation)
    {
        $circulation->expireHolds();

        $status = $request->query('status');
        $statuses = [Reservation::STATUS_WAITING, Reservation::STATUS_READY, Reservation::STATUS_FULFILLED, Reservation::STATUS_CANCELLED, Reservation::STATUS_EXPIRED];

        $reservations = Reservation::with(['user', 'book'])
            ->when(
                in_array($status, $statuses, true),
                fn ($q) => $q->where('status', $status),
                fn ($q) => $q->active(),
            )
            // Siap diambil dulu, lalu urutan antrean per buku.
            ->orderByRaw("CASE WHEN status = 'ready' THEN 0 ELSE 1 END")
            ->orderBy('book_id')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.reservations', compact('reservations', 'status'));
    }
}
