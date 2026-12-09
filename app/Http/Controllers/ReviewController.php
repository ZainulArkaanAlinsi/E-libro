<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    // Satu ulasan per anggota per buku; mengirim lagi berarti memperbarui ulasan.
    public function store(Request $request, Book $book): RedirectResponse
    {
        abort_unless($book->is_published, 404);
        $user = $request->user();

        if ($user->isAdmin() || ! $user->canReview($book)) {
            return redirect()->back()->with('error', 'Ulasan hanya untuk anggota yang pernah meminjam atau membaca buku ini.');
        }

        $data = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'body' => 'nullable|string|max:2000',
        ]);
        $data['body'] = filled($data['body'] ?? null) ? trim($data['body']) : null;

        DB::transaction(function () use ($user, $book, $data) {
            $user->reviews()->updateOrCreate(['book_id' => $book->id], $data);
            $book->refreshRating();
        });

        return redirect()->to(route('book.show', $book->slug).'#ulasan')->with('success', 'Ulasan disimpan. Terima kasih!');
    }

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        abort_unless($review->user_id === $request->user()->id, 404);

        DB::transaction(function () use ($review) {
            $review->delete();
            $review->book->refreshRating();
        });

        return redirect()->back()->with('success', 'Ulasan dihapus.');
    }
}
