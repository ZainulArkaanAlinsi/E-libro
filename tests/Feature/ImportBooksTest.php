<?php

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('imports books from Open Library and skips incomplete or duplicate ones', function () {
    Book::factory()->create(['title' => 'Already Here', 'slug' => 'already-here']);

    Http::fake([
        'openlibrary.org/search.json*' => Http::response(['docs' => [
            ['title' => 'Dune', 'author_name' => ['Frank Herbert'], 'first_publish_year' => 1965,
                'number_of_pages_median' => 412, 'cover_i' => 123, 'first_sentence' => ['A beginning is a delicate time.']],
            ['title' => 'No Cover Book', 'author_name' => ['X'], 'first_publish_year' => 2000],
            ['title' => 'Already Here', 'author_name' => ['Y'], 'first_publish_year' => 2001, 'cover_i' => 5],
            ['title' => 'Too Old', 'author_name' => ['Z'], 'first_publish_year' => 1850, 'cover_i' => 6],
        ]]),
    ]);

    $this->artisan('books:import', ['--subjects' => 'fiction', '--limit' => 10])
        ->expectsOutputToContain('Imported 1 books')
        ->assertSuccessful();

    $dune = Book::where('title', 'Dune')->first();
    expect($dune)->not->toBeNull()
        ->and($dune->slug)->toBe('dune')
        ->and($dune->status)->toBe('available')
        ->and($dune->page_count)->toBe(412)
        ->and($dune->cover_url)->toBe('https://covers.openlibrary.org/b/id/123-L.jpg')
        ->and($dune->description)->toBe('A beginning is a delicate time.');
});

it('falls back to a placeholder cover when a book has no image', function () {
    $book = Book::factory()->create(['image' => null]);

    expect($book->cover_url)->toStartWith('data:image/svg+xml;base64,');
});
