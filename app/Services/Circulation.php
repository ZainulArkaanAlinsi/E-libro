<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrow;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\LibraryNotice;
use Illuminate\Support\Facades\DB;

/**
 * Aturan sirkulasi yang dipakai bersama: siapa yang mendapat buku saat buku
 * kembali, kapan masa simpan reservasi habis, dan berapa dendanya.
 */
class Circulation
{
    /**
     * Ada eksemplar yang mungkin baru bebas (dikembalikan, permintaan ditolak, reservasi
     * gugur, atau eksemplar ditambah). Eksemplar bebas diberikan ke pemesan terdepan;
     * sisanya tersedia untuk dipinjam. Harus dipanggil di dalam transaksi dengan baris
     * buku sudah dikunci.
     */
    public function release(Book $book): void
    {
        while ($book->availableCopiesCount() > 0) {
            $next = Reservation::where('book_id', $book->id)
                ->where('status', Reservation::STATUS_WAITING)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();
            if (! $next) {
                break;
            }

            $next->update([
                'status' => Reservation::STATUS_READY,
                'ready_at' => now(),
                'expires_at' => now()->addDays((int) config('library.hold_days')),
                'book_copy_id' => $book->freeCopy()?->id,
            ]);

            $this->notify($next->user_id, new LibraryNotice(
                'reservation_ready',
                'Reservasi siap diambil',
                '"'.$book->title.'" disimpan untukmu sampai '.$next->expires_at->libraryTime()->translatedFormat('d M Y, H:i T').'. Ajukan pinjam sebelum itu.',
                route('book.show', $book->slug),
            ));
        }

        $book->syncAvailability();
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
                $this->release($book);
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
                $this->release($book);
            }

            return true;
        });
    }

    /**
     * Eksemplar pinjaman ini hilang: tandai eksemplarnya, dan bila tidak ada eksemplar
     * lain yang beredar, batalkan antrean reservasinya. Buku harus sudah dikunci.
     */
    public function markCopyLost(Borrow $borrow, Book $book): void
    {
        $copy = $borrow->book_copy_id ? BookCopy::find($borrow->book_copy_id) : null;
        if (! $copy || ! $copy->isCirculating()) {
            // Peminjaman lama tanpa catatan eksemplar: anggap eksemplar beredar yang tidak terpakai.
            $copy = $book->freeCopy() ?? $book->copies()->where('condition', BookCopy::CIRCULATING)->orderBy('id')->first();
        }
        if ($copy) {
            $copy->update(['condition' => BookCopy::LOST]);
            $borrow->update(['book_copy_id' => $copy->id]);
        }

        if ($book->circulatingCopiesCount() === 0) {
            Reservation::where('book_id', $book->id)
                ->active()
                ->update(['status' => Reservation::STATUS_CANCELLED, 'updated_at' => now()]);
        }
        $book->syncAvailability();
    }

    /**
     * Perpanjang tenggat sebanyak loan_days. Mengembalikan pesan galat, atau null bila berhasil.
     */
    public function renew(Borrow $borrow, User $user): ?string
    {
        if ($reason = $user->circulationBlockReason()) {
            return $reason;
        }

        return DB::transaction(function () use ($borrow) {
            // Kunci buku dulu (sama dengan reservasi) supaya antrean baru tidak lolos di tengah jalan.
            Book::lockForUpdate()->find($borrow->book_id);
            $borrow = Borrow::lockForUpdate()->find($borrow->id);

            if ($reason = $borrow->renewalBlockReason()) {
                return $reason;
            }

            $borrow->update([
                'returned_at' => $borrow->returned_at->copy()->addDays((int) config('library.loan_days')),
                'renewal_count' => $borrow->renewal_count + 1,
                'due_reminder_sent_at' => null,
            ]);

            return null;
        });
    }

    /**
     * Ingatkan anggota yang tenggatnya hari ini atau besok (zona waktu perpustakaan).
     * Tiap pinjaman hanya diingatkan sekali per tenggat.
     */
    public function sendDueReminders(?int $userId = null): int
    {
        $tz = config('library.timezone');
        $from = now($tz)->startOfDay()->setTimezone(config('app.timezone'));
        $until = now($tz)->addDays(2)->startOfDay()->setTimezone(config('app.timezone'));

        $borrows = Borrow::with('book')
            ->where('status', Borrow::STATUS_BORROWED)
            ->whereNull('due_reminder_sent_at')
            ->where('returned_at', '>=', $from)
            ->where('returned_at', '<', $until)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->get();

        $sent = 0;
        foreach ($borrows as $borrow) {
            // Tandai dulu secara atomik supaya dua permintaan bersamaan tidak mengirim dua kali.
            $claimed = Borrow::whereKey($borrow->id)->whereNull('due_reminder_sent_at')->update(['due_reminder_sent_at' => now()]);
            if (! $claimed) {
                continue;
            }

            $due = $borrow->returned_at->libraryTime();
            $when = $due->isSameDay(now($tz)) ? 'hari ini' : 'besok';
            $this->notify($borrow->user_id, new LibraryNotice(
                'due_soon',
                'Tenggat pengembalian '.$when,
                'Kembalikan "'.$borrow->book->title.'" paling lambat '.$due->translatedFormat('d M Y').' supaya tidak kena denda'
                    .($borrow->renewalBlockReason() === null ? ', atau perpanjang pinjamannya.' : '.'),
                route('member.borrows'),
            ));
            $sent++;
        }

        return $sent;
    }

    /** Kirim pemberitahuan ke anggota; dipakai juga oleh alur admin. */
    public function notify(int $userId, LibraryNotice $notice): void
    {
        $user = User::find($userId);
        if (! $user) {
            return;
        }

        $user->notify($notice);

        // Email dikirim setelah respons selesai: tidak menahan transaksi atau
        // halaman, dan kegagalan SMTP tidak membatalkan aksi pustakawan.
        if (config('library.mail_notifications') && filled($user->email)) {
            app()->terminating(function () use ($user, $notice) {
                try {
                    $user->notifyNow($notice, ['mail']);
                } catch (\Throwable $e) {
                    report($e);
                }
            });
        }
    }

    public function lateFine(Borrow $borrow): int
    {
        return $borrow->overdueDays() * (int) config('library.fine_per_day');
    }

}
