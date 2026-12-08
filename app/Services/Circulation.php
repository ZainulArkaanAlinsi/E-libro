<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;

/**
 * Aturan sirkulasi yang dipakai bersama: siapa yang mendapat buku saat buku
 * kembali, kapan masa simpan reservasi habis, dan berapa dendanya.
 */
class Circulation
{
    /**
     * Buku baru saja bebas (dikembalikan, permintaan ditolak, atau reservasi gugur).
     * Berikan ke pemesan terdepan bila ada; kalau tidak, buku kembali tersedia.
     * Harus dipanggil di dalam transaksi.
     */
    public function release(Book $book): void
    {
        $next = Reservation::where('book_id', $book->id)
            ->where('status', Reservation::STATUS_WAITING)
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if ($next) {
            $next->update([
                'status' => Reservation::STATUS_READY,
                'ready_at' => now(),
                'expires_at' => now()->addDays((int) config('library.hold_days')),
            ]);
            $book->update(['status' => Book::STATUS_UNAVAILABLE]);

            return;
        }

        $book->update(['status' => Book::STATUS_AVAILABLE]);
    }

    /**
     * Gugurkan reservasi siap-ambil yang masa simpannya sudah lewat, lalu
     * teruskan bukunya ke antrean berikutnya. Aman dipanggil berulang.
     */
    public function expireHolds(?int $bookId = null): int
    {
        $ids = Reservation::where('status', Reservation::STATUS_READY)
            ->where('expires_at', '<=', now())
            ->when($bookId, fn ($q) => $q->where('book_id', $bookId))
            ->pluck('id');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id) {
                // Urutan kunci sama dengan alur peminjaman: buku dulu, baru reservasi.
                $bookId = Reservation::whereKey($id)->value('book_id');
                $book = $bookId ? Book::lockForUpdate()->find($bookId) : null;
                $reservation = Reservation::lockForUpdate()->find($id);
                if (! $book || ! $reservation || $reservation->status !== Reservation::STATUS_READY || $reservation->expires_at?->isFuture()) {
                    return;
                }

                $reservation->update(['status' => Reservation::STATUS_EXPIRED]);
                $this->releaseIfIdle($book);
            });
        }

        return $ids->count();
    }

    /** Batalkan reservasi; bila bukunya sedang disimpan untuk pemesan ini, teruskan. */
    public function cancel(Reservation $reservation): bool
    {
        return DB::transaction(function () use ($reservation) {
            // Urutan kunci sama dengan alur peminjaman: buku dulu, baru reservasi.
            $book = Book::lockForUpdate()->find($reservation->book_id);
            $reservation = Reservation::lockForUpdate()->find($reservation->id);
            if (! $book || ! $reservation || ! $reservation->isActive()) {
                return false;
            }

            $wasHeld = $reservation->status === Reservation::STATUS_READY;
            $reservation->update(['status' => Reservation::STATUS_CANCELLED]);

            if ($wasHeld) {
                $this->releaseIfIdle($book);
            }

            return true;
        });
    }

    /** Buku hilang: tidak ada salinan yang bisa diberikan ke antrean. */
    public function cancelQueue(Book $book): void
    {
        Reservation::where('book_id', $book->id)
            ->active()
            ->update(['status' => Reservation::STATUS_CANCELLED, 'updated_at' => now()]);
    }

    public function lateFine(Borrow $borrow): int
    {
        return $borrow->overdueDays() * (int) config('library.fine_per_day');
    }

    /** Dipanggil dengan baris buku yang sudah dikunci. */
    private function releaseIfIdle(Book $book): void
    {
        $inUse = Borrow::where('book_id', $book->id)
            ->whereIn('status', [Borrow::STATUS_PENDING, Borrow::STATUS_BORROWED])
            ->exists()
            || Reservation::where('book_id', $book->id)->where('status', Reservation::STATUS_READY)->exists();

        if (! $inUse) {
            $this->release($book);
        }
    }
}
