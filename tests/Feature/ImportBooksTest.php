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
            ['title' => 'Too Old', 'author_name' => ['Z'], 'first_publish_year' => 850, 'cover_i' => 6],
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

it('marks a book readable online only when Internet Archive confirms public domain', function () {
    Http::fake([
        'openlibrary.org/search.json*' => Http::response(['docs' => [
            ['key' => '/works/OL1W', 'title' => 'Frankenstein', 'author_name' => ['Mary Shelley'], 'first_publish_year' => 1818,
                'cover_i' => 1, 'ebook_access' => 'public', 'public_scan_b' => true, 'ia' => ['lendingcopy0000shel', 'frankensteinormo00shel_8'],
                'isbn' => ['9780141439471'], 'publisher' => ['Penguin']],
            ['key' => '/works/OL2W', 'title' => 'Modern Novel', 'author_name' => ['Someone'], 'first_publish_year' => 2001,
                'cover_i' => 2, 'ebook_access' => 'borrowable', 'ia' => ['modernnovel0000some']],
        ]]),
        'archive.org/metadata/lendingcopy0000shel/*' => Http::response(['result' => ['mediatype' => 'texts', 'collection' => ['inlibrary', 'printdisabled'], 'date' => '1999']]),
        'archive.org/metadata/frankensteinormo00shel_8/*' => Http::response(['result' => ['mediatype' => 'texts', 'collection' => ['americana'], 'possible-copyright-status' => 'NOT_IN_COPYRIGHT', 'date' => '1849', 'title' => 'Frankenstein; or, The modern Prometheus', 'language' => 'eng']]),
    ]);

    $this->artisan('books:import', ['--subjects' => 'classics', '--limit' => 10])->assertSuccessful();

    $free = Book::where('title', 'Frankenstein')->first();
    expect($free->access_type)->toBe(Book::ACCESS_PUBLIC_DOMAIN)
        ->and($free->ia_identifier)->toBe('frankensteinormo00shel_8')
        ->and($free->isbn)->toBe('9780141439471')
        ->and($free->category->name)->toBe('Classics');

    $restricted = Book::where('title', 'Modern Novel')->first();
    expect($restricted->access_type)->toBe(Book::ACCESS_PHYSICAL_ONLY)
        ->and($restricted->ia_identifier)->toBeNull();
});

it('falls back to a placeholder cover when a book has no image', function () {
    $book = Book::factory()->create(['image' => null]);

    expect($book->cover_url)->toStartWith('data:image/svg+xml;base64,');
});
