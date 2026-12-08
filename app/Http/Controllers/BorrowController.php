<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Reservation;
use App\Services\Circulation;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BorrowController extends Controller
{
    public function __construct(private Circulation $circulation)
    {
    }

    // User mengajukan peminjaman; buku langsung di-reserve (unavailable) sampai admin memutuskan.
    // Buku yang sedang disimpan untuk pemesan hanya bisa diajukan oleh pemesan itu.
    public function request(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        if ($reason = $user->circulationBlockReason()) {
            return redirect()->back()->with('error', $reason);
        }

        $this->circulation->expireHolds($id);

        $error = DB::transaction(function () use ($id, $user) {
            $book = Book::published()->whereKey($id)->lockForUpdate()->first();

            if (! $book) {
                return 'Book not found';
            }

            $hold = Reservation::where('book_id', $book->id)
                ->where('user_id', $user->id)
                ->where('status', Reservation::STATUS_READY)
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (! $book->isAvailable() && ! $hold) {
                return 'Book is unavailable';
            }

            $user->borrows()->create([
                'book_id' => $book->id,
                'status' => Borrow::STATUS_PENDING,
                'returned_at' => now()->addDays((int) config('library.loan_days')),
            ]);
            $book->update(['status' => Book::STATUS_UNAVAILABLE]);
            $hold?->update(['status' => Reservation::STATUS_FULFILLED]);

            return null;
        });

        if ($error) {
            return redirect()->back()->with('error', $error);
        }

        return redirect()->route('dashboard.index')->with('success', 'Borrow request sent, waiting for admin approval');
    }

    public function accept(Request $request): RedirectResponse
    {
        return $this->transition($request, Borrow::STATUS_PENDING, function (Borrow $borrow) {
            $borrow->update([
                'status' => Borrow::STATUS_BORROWED,
                'returned_at' => now()->addDays((int) config('library.loan_days')),
            ]);
            $borrow->book->update(['status' => Book::STATUS_UNAVAILABLE]);
            $borrow->book->increment('borrow_count');
        }, 'Borrow request accepted');
    }

    public function decline(Request $request): RedirectResponse
    {
        return $this->transition($request, Borrow::STATUS_PENDING, function (Borrow $borrow) {
            $borrow->update(['status' => Borrow::STATUS_REJECTED, 'closed_at' => now()]);
            $this->circulation->release($borrow->book);
        }, 'Borrow request rejected');
    }

    public function markReturned(Request $request): RedirectResponse
    {
        $fine = 0;
        $response = $this->transition($request, Borrow::STATUS_BORROWED, function (Borrow $borrow) use (&$fine) {
            $borrow->closed_at = now();
            $fine = $this->circulation->lateFine($borrow);
            $borrow->update([
                'status' => Borrow::STATUS_RETURNED,
                'fine_amount' => $fine,
            ]);
            $this->circulation->release($borrow->book);
        }, 'Book marked as returned');

        return $fine > 0
            ? $response->with('success', 'Buku dikembalikan. Denda keterlambatan '.Money::rupiah($fine).' dicatat.')
            : $response;
    }

    public function markLost(Request $request): RedirectResponse
    {
        // Buku hilang tetap unavailable; antrean reservasinya dibatalkan.
        return $this->transition($request, Borrow::STATUS_BORROWED, function (Borrow $borrow) {
            $borrow->closed_at = now();
            $borrow->update([
                'status' => Borrow::STATUS_LOST,
                'fine_amount' => $this->circulation->lateFine($borrow) + (int) config('library.lost_book_fee'),
            ]);
            $this->circulation->cancelQueue($borrow->book);
        }, 'Book marked as lost');
    }

    /**
     * Ubah status peminjaman hanya bila status sekarang sesuai $from.
     */
    private function transition(Request $request, string $from, callable $apply, string $message): RedirectResponse
    {
        $request->validate([
            'id' => 'required|integer|exists:borrows,id',
        ]);

        $ok = DB::transaction(function () use ($request, $from, $apply) {
            $borrow = Borrow::lockForUpdate()->find($request->integer('id'));

            if ($borrow->status !== $from) {
                return false;
            }
            $borrow->setRelation('book', Book::lockForUpdate()->find($borrow->book_id));
            $apply($borrow);

            return true;
        });

        if (! $ok) {
            return redirect()->back()->with('error', 'Borrow status has already changed');
        }

        return redirect()->back()->with('success', $message);
    }
}
