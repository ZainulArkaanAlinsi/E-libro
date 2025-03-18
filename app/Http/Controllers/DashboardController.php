<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrow;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;





class DashboardController extends Controller
{
    public function index()
    {
        if (Auth::user()->role == 'admin') {
            $pendingBorrow = Borrow::where('status', 'pending')->get();
            return view('dashboard.admin.dashboard', compact('pendingBorrow'));
        }



        $books = Book::latest()->paginate(10);
        return view('dashboard.user.dashboard', compact('books'));
    }


    public function borrow(Request $request)
    {
        $book = Book::where('slug', $request->slug)->first();
        if (!$book) {
            return redirect()->route('dashboard.index')->with("error", "Book not found");
        }
        return view('dashboard.user.borrow', compact('book'));
    }

    public function borrowList(Request $request)
    {
        $borrows = Borrow::latest()->whereNotIn('status', ['rejected', 'returned'])->paginate(10);
        foreach ($borrows as $borrow) {
            $borrow->returned_at = Carbon::parse($borrow->returned_at);
            $borrow->created_at = Carbon::parse($borrow->created_at);
        }
        return view('dashboard.admin.borrow-list', compact('borrows'));
    }
}
