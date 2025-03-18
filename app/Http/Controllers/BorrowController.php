<?php

namespace App\Http\Controllers;


use Illuminate\Http\Request;
use App\Models\Book;
use Illuminate\Support\Facades\Auth;
use App\Models\Borrow;

class BorrowController extends Controller
{
    public function request(Request $request)
    {
        $book = Book::find($request->id);
        if (!$book) {
            return redirect()->back()->with("error", "Book not found");
        }



        try {
            if ($book->status == 'Unavailable') {
                throw new \Exception("Book is unavailable");
            }
            $returnedAt = now()->addDays(7);
            $user = Auth::user();
            $borrow = $user->borrows()->create([
                'book_id' => $book->id,
                'returned_at' => $returnedAt,
            ]);

            if ($borrow) {
                $borrow->book()->update(['status' => 'Unavailable']);
                return redirect()->route('dashboard.index')->with("success", "Book borrowed successfully");
            } else {
                throw new \Exception("Failed to borrow book");
            }
        } catch (\Exception $e) {
            return redirect()->back()->with("error", $e->getMessage());
        }
    }
    public function accept(Request $request)
    {
        $request->validate([
            'id' => "required|exists:borrows",
        ]);

        try {
            $borrow = Borrow::find($request->id);
            $borrow->book()->update([
                "status" => "Unavailable", "borrow_count" => $borrow->book->borrow_count + 1
            ]);
            $borrow->update([
                'status' => 'borrowed',
            ]);
            return redirect()->route('dashboard.index')->with("success", "Book accepted successfully");
        } catch (\Exception $e) {
            // dd($e->getMessage());
            return redirect()->back()->with("error", $e->getMessage());
        }
    }


    public function decline(Request $request)
    {
        $request->validate([
            'id' => "required|exists:borrows",
        ]);

        try {
            $borrow = Borrow::find($request->id);
            $borrow->update([
                'status' => 'rejected',
            ]);

            $borrow->book()->update([
                'status' => 'Available',
            ]);
            return redirect()->route('dashboard.index')->with("success", "Book accepted successfully");
        } catch (\Exception $e) {
            return redirect()->back()->with("error", $e->getMessage());
        }
    }
}
