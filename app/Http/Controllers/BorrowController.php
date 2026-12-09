<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Reservation;
use App\Notifications\LibraryNotice;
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
                return 'Buku tidak ditemukan.';
            }

            $hold = Reservation::where('book_id', $book->id)
                ->where('user_id', $user->id)
                ->where('status', Reservation::STATUS_READY)
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (! $hold && (! $book->isAvailable() || $book->availableCopiesCount() < 1)) {
                return 'Buku ini sedang tidak tersedia.';
            }
            if ($user->borrows()->where('book_id', $book->id)->whereIn('status', [Borrow::STATUS_PENDING, Borrow::STATUS_BORROWED])->exists()) {
                return 'Kamu sedang meminjam atau mengajukan buku ini.';
            }

            $user->borrows()->create([
                'book_id' => $book->id,
                'book_copy_id' => $hold?->book_copy_id ?? $book->freeCopy()?->id,
                'status' => Borrow::STATUS_PENDING,
                'returned_at' => now()->addDays((int) config('library.loan_days')),
            ]);
            $hold?->update(['status' => Reservation::STATUS_FULFILLED]);
            $book->syncAvailability();

            return null;
        });

        if ($error) {
            return redirect()->back()->with('error', $error);
        }

        return redirect()->route('dashboard.index')->with('success', 'Permintaan pinjam terkirim, menunggu persetujuan pustakawan.');
    }

    public function renew(Request $request, Borrow $borrow): RedirectResponse
    {
        abort_unless($borrow->user_id === $request->user()->id, 404);

        if ($error = $this->circulation->renew($borrow, $request->user())) {
            return redirect()->back()->with('error', $error);
        }

        return redirect()->back()->with('success', 'Pinjaman diperpanjang sampai '.$borrow->fresh()->returned_at->libraryTime()->translatedFormat('d M Y').'.');
    }

    public function accept(Request $request): RedirectResponse
    {
        return $this->transition($request, Borrow::STATUS_PENDING, function (Borrow $borrow) {
            $borrow->update([
                'status' => Borrow::STATUS_BORROWED,
                'returned_at' => now()->addDays((int) config('library.loan_days')),
            ]);
            $borrow->book->increment('borrow_count');
            $borrow->book->syncAvailability();
            $this->circulation->notify($borrow->user_id, new LibraryNotice(
                'borrow_accepted',
                'Peminjaman disetujui',
                '"'.$borrow->book->title.'" boleh kamu ambil. Kembalikan paling lambat '.$borrow->returned_at->libraryTime()->translatedFormat('d M Y').'.',
                route('member.borrows'),
            ));
        }, 'Peminjaman disetujui.');
    }

    public function decline(Request $request): RedirectResponse
    {
        return $this->transition($request, Borrow::STATUS_PENDING, function (Borrow $borrow) {
            $borrow->update(['status' => Borrow::STATUS_REJECTED, 'closed_at' => now()]);
            $this->circulation->release($borrow->book);
            $this->circulation->notify($borrow->user_id, new LibraryNotice(
                'borrow_rejected',
                'Peminjaman ditolak',
                'Permintaan pinjam "'.$borrow->book->title.'" ditolak pustakawan.',
                route('book.show', $borrow->book->slug),
            ));
        }, 'Permintaan pinjam ditolak.');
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
            if ($fine > 0) {
                $this->circulation->notify($borrow->user_id, new LibraryNotice(
                    'fine_recorded',
                    'Denda keterlambatan dicatat',
                    '"'.$borrow->book->title.'" kembali terlambat '.$borrow->overdueDays().' hari. Denda '.Money::rupiah($fine).'.',
                    route('member.borrows').'#bayar-denda',
                ));
            }
        }, 'Buku dicatat kembali.');

        return $fine > 0
            ? $response->with('success', 'Buku dikembalikan. Denda keterlambatan '.Money::rupiah($fine).' dicatat.')
            : $response;
    }

    public function markLost(Request $request): RedirectResponse
    {
        // Eksemplarnya dicatat hilang; antrean dibatalkan hanya bila tidak ada eksemplar lain.
        return $this->transition($request, Borrow::STATUS_BORROWED, function (Borrow $borrow) {
            $borrow->closed_at = now();
            $borrow->update([
                'status' => Borrow::STATUS_LOST,
                'fine_amount' => $this->circulation->lateFine($borrow) + (int) config('library.lost_book_fee'),
            ]);
            $this->circulation->markCopyLost($borrow, $borrow->book);
            $this->circulation->notify($borrow->user_id, new LibraryNotice(
                'fine_recorded',
                'Buku dicatat hilang',
                '"'.$borrow->book->title.'" dicatat hilang. Biaya penggantian dan denda '.Money::rupiah($borrow->fine_amount).'.',
                route('member.borrows').'#bayar-denda',
            ));
        }, 'Buku dicatat hilang.');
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
            return redirect()->back()->with('error', 'Status peminjaman sudah berubah.');
        }

        return redirect()->back()->with('success', $message);
    }
}
