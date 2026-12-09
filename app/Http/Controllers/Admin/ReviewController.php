<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $hidden = $request->query('status') === 'hidden';

        $reviews = Review::with(['user', 'book'])
            ->where('is_hidden', $hidden)
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.reviews', compact('reviews', 'hidden'));
    }

    // Sembunyikan ulasan yang melanggar aturan (atau tampilkan lagi); rating buku ikut dihitung ulang.
    public function toggle(Review $review): RedirectResponse
    {
        DB::transaction(function () use ($review) {
            $review->update(['is_hidden' => ! $review->is_hidden]);
            $review->book->refreshRating();
        });

        return redirect()->back()->with('success', $review->is_hidden ? 'Ulasan disembunyikan.' : 'Ulasan ditampilkan lagi.');
    }
}
