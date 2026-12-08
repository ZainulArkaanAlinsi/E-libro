<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\ReadingSession;
use Illuminate\Http\Request;

class ReaderController extends Controller
{
    public function show(Request $request, string $slug)
    {
        $book = Book::published()->where('slug', $slug)->firstOrFail();

        // Hak baca diperiksa di server: hanya buku public domain terverifikasi.
        abort_unless($book->isReadableOnline(), 403, 'Buku ini tidak tersedia untuk dibaca online.');

        if ($user = $request->user()) {
            ReadingSession::updateOrCreate(
                ['user_id' => $user->id, 'book_id' => $book->id],
                ['last_opened_at' => now()],
            );
        }

        return view('public.reader', compact('book'));
    }
}
