<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrow;
use App\Services\PythonService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, PythonService $python)
    {
        if ($request->user()->role === 'admin') {
            $pendingBorrow = Borrow::with(['user', 'book'])
                ->where('status', Borrow::STATUS_PENDING)
                ->latest()
                ->get();

            $stats = $python->stats();

            return view('dashboard.admin.dashboard', compact('pendingBorrow', 'stats'));
        }

        $books = Book::latest()->paginate(10);

        return view('dashboard.user.dashboard', compact('books'));
    }

    public function borrow(Request $request)
    {
        $book = Book::where('slug', $request->slug)->first();
        if (! $book) {
            return redirect()->route('dashboard.index')->with('error', 'Book not found');
        }

        return view('dashboard.user.borrow', compact('book'));
    }

    public function borrowList()
    {
        $borrows = Borrow::with(['user', 'book'])
            ->whereNotIn('status', [Borrow::STATUS_REJECTED, Borrow::STATUS_RETURNED])
            ->latest()
            ->paginate(10);

        return view('dashboard.admin.borrow-list', compact('borrows'));
    }
}
