<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrow;
use App\Models\Reservation;
use App\Services\Circulation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookCopyController extends Controller
{
    public function __construct(private Circulation $circulation)
    {
    }

    public function store(Request $request, Book $book): RedirectResponse
    {
        $data = $request->validate(['quantity' => 'required|integer|between:1,50']);

        DB::transaction(function () use ($book, $data) {
            $book = Book::lockForUpdate()->find($book->id);
            for ($i = 0; $i < $data['quantity']; $i++) {
                $book->copies()->create(['code' => BookCopy::nextCode($book)]);
            }
            // Eksemplar baru langsung melayani antrean reservasi bila ada.
            $this->circulation->release($book);
        });

        return redirect()->back()->with('success', $data['quantity'].' eksemplar ditambahkan.');
    }

    // Tarik eksemplar dari sirkulasi (rusak/disiangi), atau kembalikan eksemplar hilang/ditarik ke rak.
    public function update(Request $request, BookCopy $copy): RedirectResponse
    {
        $data = $request->validate(['condition' => 'required|in:'.BookCopy::CIRCULATING.','.BookCopy::WITHDRAWN]);

        $error = DB::transaction(function () use ($copy, $data) {
            $book = Book::lockForUpdate()->find($copy->book_id);
            $copy = BookCopy::lockForUpdate()->find($copy->id);

            if ($data['condition'] === BookCopy::WITHDRAWN) {
                $inUse = Borrow::where('book_copy_id', $copy->id)->whereIn('status', [Borrow::STATUS_PENDING, Borrow::STATUS_BORROWED])->exists()
                    || Reservation::where('book_copy_id', $copy->id)->where('status', Reservation::STATUS_READY)->exists();
                if ($inUse) {
                    return 'Eksemplar ini sedang dipinjam atau disimpan untuk pemesan.';
                }
                // Tanpa eksemplar ini, pinjaman/penyimpanan aktif tetap harus punya eksemplar.
                if ($book->availableCopiesCount() < 1 && $copy->isCirculating()) {
                    return 'Semua eksemplar lain sedang dipakai; tarik eksemplar setelah ada yang kembali.';
                }
            }

            $copy->update(['condition' => $data['condition']]);
            $this->circulation->release($book);

            return null;
        });

        if ($error) {
            return redirect()->back()->with('error', $error);
        }

        return redirect()->back()->with('success', $data['condition'] === BookCopy::WITHDRAWN ? 'Eksemplar ditarik dari sirkulasi.' : 'Eksemplar kembali beredar.');
    }
}
