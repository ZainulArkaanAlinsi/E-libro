<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BorrowController extends Controller
{
    private const BORROW_DAYS = 7;

    // User mengajukan peminjaman; buku langsung di-reserve (unavailable) sampai admin memutuskan.
    public function request(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        $error = DB::transaction(function () use ($id, $user) {
            $book = Book::published()->whereKey($id)->lockForUpdate()->first();

            if (! $book) {
                return 'Book not found';
            }
            if (! $book->isAvailable()) {
                return 'Book is unavailable';
            }

            $user->borrows()->create([
                'book_id' => $book->id,
                'status' => Borrow::STATUS_PENDING,
                'returned_at' => now()->addDays(self::BORROW_DAYS),
            ]);
            $book->update(['status' => Book::STATUS_UNAVAILABLE]);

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
                'returned_at' => now()->addDays(self::BORROW_DAYS),
            ]);
            $borrow->book->update(['status' => Book::STATUS_UNAVAILABLE]);
            $borrow->book->increment('borrow_count');
        }, 'Borrow request accepted');
    }

    public function decline(Request $request): RedirectResponse
    {
        return $this->transition($request, Borrow::STATUS_PENDING, function (Borrow $borrow) {
            $borrow->update(['status' => Borrow::STATUS_REJECTED]);
            $borrow->book->update(['status' => Book::STATUS_AVAILABLE]);
        }, 'Borrow request rejected');
    }

    public function markReturned(Request $request): RedirectResponse
    {
        return $this->transition($request, Borrow::STATUS_BORROWED, function (Borrow $borrow) {
            $borrow->update(['status' => Borrow::STATUS_RETURNED]);
            $borrow->book->update(['status' => Book::STATUS_AVAILABLE]);
        }, 'Book marked as returned');
    }

    public function markLost(Request $request): RedirectResponse
    {
        // Buku hilang tetap unavailable.
        return $this->transition($request, Borrow::STATUS_BORROWED, function (Borrow $borrow) {
            $borrow->update(['status' => Borrow::STATUS_LOST]);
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
            $borrow = Borrow::with('book')->lockForUpdate()->find($request->integer('id'));

            if ($borrow->status !== $from) {
                return false;
            }
            $apply($borrow);

            return true;
        });

        if (! $ok) {
            return redirect()->back()->with('error', 'Borrow status has already changed');
        }

        return redirect()->back()->with('success', $message);
    }
}
