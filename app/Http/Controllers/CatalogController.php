<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Services\Circulation;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    private const SORTS = ['newest', 'popular', 'rating', 'title', 'year'];

    public function index(Request $request)
    {
        return $this->render($request, null);
    }

    public function category(Request $request, string $slug)
    {
        $category = Category::where('slug', $slug)->firstOrFail();

        return $this->render($request, $category);
    }

    private function render(Request $request, ?Category $category)
    {
        // Reservasi kedaluwarsa dilepas dulu agar status "tersedia" di katalog akurat.
        app(Circulation::class)->expireHolds();

        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'sort' => 'nullable|in:'.implode(',', self::SORTS),
            'available' => 'nullable|boolean',
            'online' => 'nullable|boolean',
        ]);
        $sort = $filters['sort'] ?? 'newest';

        $query = Book::published()
            ->with('category')
            ->search($filters['q'] ?? null)
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->when($request->boolean('available'), fn ($q) => $q->where('status', Book::STATUS_AVAILABLE))
            ->when($request->boolean('online'), fn ($q) => $q->readableOnline());

        match ($sort) {
            'popular' => $query->withCount('borrows')->orderByDesc('borrows_count')->latest(),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('rating_count')->whereNotNull('rating_avg'),
            'title' => $query->orderBy('title'),
            'year' => $query->orderByDesc('published_year'),
            default => $query->latest(),
        };

        $books = $query->paginate(24)->withQueryString();
        $categories = Category::withCount(['books' => fn ($q) => $q->published()])
            ->orderBy('name')
            ->get()
            ->filter(fn ($c) => $c->books_count > 0);

        return view('public.catalog', compact('books', 'categories', 'category', 'filters', 'sort'));
    }
}
