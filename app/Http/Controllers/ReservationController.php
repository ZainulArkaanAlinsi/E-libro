<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Reservation;
use App\Services\Circulation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservationController extends Controller
{
    public function __construct(private Circulation $circulation)
    {
    }

    // Anggota memesan buku yang sedang dipinjam orang lain; masuk antrean.
    public function store(Request $request, Book $book): RedirectResponse
    {
        abort_unless($book->is_published, 404);
        $user = $request->user();

        if ($reason = $user->circulationBlockReason()) {
            return redirect()->back()->with('error', $reason);
        }

        $this->circulation->expireHolds($book->id);

        $error = DB::transaction(function () use ($book, $user) {
            $book = Book::lockForUpdate()->find($book->id);

            if ($book->isAvailable()) {
                return 'Buku ini sedang tersedia. Ajukan pinjam langsung.';
            }

            // Buku tidak tersedia tetapi tidak ada yang memegangnya: hilang / keluar sirkulasi.
            $held = $book->borrows()->whereIn('status', [Borrow::STATUS_PENDING, Borrow::STATUS_BORROWED])->exists()
                || Reservation::where('book_id', $book->id)->where('status', Reservation::STATUS_READY)->exists();
            if (! $held) {
                return 'Buku ini sedang tidak dalam sirkulasi, jadi belum bisa dipesan.';
            }

            if ($user->borrows()->where('book_id', $book->id)->whereIn('status', [Borrow::STATUS_PENDING, Borrow::STATUS_BORROWED])->exists()) {
                return 'Kamu sedang meminjam atau mengajukan buku ini.';
            }
            if ($user->reservations()->where('book_id', $book->id)->active()->exists()) {
                return 'Kamu sudah memesan buku ini.';
            }
            if ($user->reservations()->active()->count() >= (int) config('library.max_active_reservations')) {
                return 'Batas reservasi aktif tercapai ('.config('library.max_active_reservations').' buku).';
            }

            $user->reservations()->create(['book_id' => $book->id]);

            return null;
        });

        if ($error) {
            return redirect()->back()->with('error', $error);
        }

        return redirect()->back()->with('success', 'Reservasi dibuat. Kami simpan bukunya untukmu begitu kembali.');
    }

    public function destroy(Request $request, Reservation $reservation): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $reservation->user_id === $user->id, 403);

        if (! $this->circulation->cancel($reservation)) {
            return redirect()->back()->with('error', 'Reservasi sudah tidak aktif.');
        }

        return redirect()->back()->with('success', 'Reservasi dibatalkan.');
    }
}
