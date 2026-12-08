<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Category;
use App\Models\User;
use App\Services\PythonService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, PythonService $python)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            $pendingBorrow = Borrow::with(['user', 'book'])
                ->where('status', Borrow::STATUS_PENDING)
                ->latest()
                ->get();

            // Angka inti dihitung langsung dari database; layanan Python untuk analitik tambahan.
            $counts = [
                'books' => Book::count(),
                'available' => Book::where('status', Book::STATUS_AVAILABLE)->count(),
                'borrowed' => Borrow::where('status', Borrow::STATUS_BORROWED)->count(),
                'overdue' => Borrow::where('status', Borrow::STATUS_BORROWED)->where('returned_at', '<', now())->count(),
                'members' => User::where('role', 'user')->count(),
                'readable' => Book::readableOnline()->count(),
                'categories' => Category::count(),
                'pending' => $pendingBorrow->count(),
            ];
            $stats = $python->stats();

            return view('admin.dashboard', compact('pendingBorrow', 'counts', 'stats'));
        }

        $active = $user->borrows()->with('book')
            ->whereIn('status', [Borrow::STATUS_BORROWED, Borrow::STATUS_PENDING])
            ->orderBy('returned_at')
            ->get();
        $reading = $user->readingSessions()->with('book')->latest('last_opened_at')->take(4)->get()
            ->filter(fn ($session) => $session->book !== null);
        $favoritesCount = $user->favorites()->count();
        $suggestions = Book::published()->readableOnline()->with('category')->inRandomOrder()->take(6)->get();

        return view('member.dashboard', compact('active', 'reading', 'favoritesCount', 'suggestions'));
    }

    public function borrowList(Request $request)
    {
        $status = $request->query('status');

        $borrows = Borrow::with(['user', 'book'])
            ->when(
                in_array($status, [Borrow::STATUS_PENDING, Borrow::STATUS_BORROWED, Borrow::STATUS_RETURNED, Borrow::STATUS_LOST, Borrow::STATUS_REJECTED], true),
                fn ($q) => $q->where('status', $status),
                fn ($q) => $q->whereNotIn('status', [Borrow::STATUS_REJECTED, Borrow::STATUS_RETURNED]),
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.borrows', compact('borrows', 'status'));
    }
}
