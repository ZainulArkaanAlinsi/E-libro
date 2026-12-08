<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Services\Circulation;
use Illuminate\Http\Response;

class PublicController extends Controller
{
    public function home(Circulation $circulation)
    {
        $circulation->expireHolds();
        $readable = Book::published()->readableOnline()->with('category')->latest()->take(6)->get();
        $newest = Book::published()->with('category')->latest()->take(10)->get();
        // Hanya buku yang benar-benar pernah dipinjam; kosong = section disembunyikan.
        $popular = Book::published()->with('category')
            ->withCount('borrows')
            ->has('borrows')
            ->orderByDesc('borrows_count')
            ->take(10)
            ->get();
        $categories = Category::withCount(['books' => fn ($q) => $q->published()])
            ->orderByDesc('books_count')
            ->get()
            ->filter(fn ($category) => $category->books_count > 0)
            ->take(12);
        $totals = [
            'books' => Book::published()->count(),
            'readable' => Book::published()->readableOnline()->count(),
            'categories' => Category::count(),
        ];

        return view('public.home', compact('readable', 'newest', 'popular', 'categories', 'totals'));
    }

    public function page(string $page)
    {
        abort_unless(in_array($page, ['about', 'services', 'contact', 'privacy', 'terms', 'policies'], true), 404);

        return view('public.pages.'.$page);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /dashboard',
            'Disallow: /my',
            'Disallow: /borrows',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $urls = collect([
            ['loc' => route('home'), 'lastmod' => null],
            ['loc' => route('catalog'), 'lastmod' => null],
        ]);

        foreach (['about', 'services', 'contact', 'policies'] as $page) {
            $urls->push(['loc' => route('page', $page), 'lastmod' => null]);
        }

        Category::whereHas('books', fn ($q) => $q->published())
            ->orderBy('id')
            ->get(['slug', 'updated_at'])
            ->each(fn ($category) => $urls->push([
                'loc' => route('catalog.category', $category->slug),
                'lastmod' => $category->updated_at,
            ]));

        Book::published()->orderBy('id')->select(['slug', 'updated_at'])->chunk(500, function ($books) use ($urls) {
            foreach ($books as $book) {
                $urls->push(['loc' => route('book.show', $book->slug), 'lastmod' => $book->updated_at]);
            }
        });

        return response()
            ->view('public.sitemap', ['urls' => $urls], 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
