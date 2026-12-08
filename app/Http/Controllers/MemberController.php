<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrow;
use App\Services\Circulation;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function borrows(Request $request, Circulation $circulation)
    {
        $circulation->expireHolds();
        $borrows = $request->user()->borrows()->with('book')->latest()->get();
        $reservations = $request->user()->reservations()->active()->with('book')->orderBy('id')->get();
        $fineTotal = $request->user()->unsettledFineTotal();
        $payments = $request->user()->finePayments()->where('status', '!=', 'cancelled')->latest()->limit(10)->get();

        $groups = [
            'active' => $borrows->where('status', Borrow::STATUS_BORROWED),
            'pending' => $borrows->where('status', Borrow::STATUS_PENDING),
            'history' => $borrows->whereIn('status', [Borrow::STATUS_RETURNED, Borrow::STATUS_LOST, Borrow::STATUS_REJECTED]),
        ];

        return view('member.borrows', compact('groups', 'reservations', 'fineTotal', 'payments'));
    }

    public function favorites(Request $request)
    {
        $books = $request->user()->favorites()->published()->with('category')->latest('favorites.created_at')->paginate(24);

        return view('member.favorites', compact('books'));
    }

    public function toggleFavorite(Request $request, Book $book)
    {
        abort_unless($book->is_published, 404);

        $result = $request->user()->favorites()->toggle($book->id);
        $added = ! empty($result['attached']);

        return redirect()->back()->with('success', $added ? 'Ditambahkan ke favorit' : 'Dihapus dari favorit');
    }
}
