<?php

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(fn () => config(['services.python.url' => 'http://python.test']));

it('shows recommendations from the python service on the book page', function () {
    $book = Book::factory()->create();
    Http::fake([
        'python.test/books/*/recommendations*' => Http::response(['items' => [
            ['id' => 99, 'title' => 'Rekomendasi Satu', 'slug' => 'rek-satu', 'author' => 'Penulis', 'image' => null],
        ]]),
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('book.show', $book->slug))
        ->assertOk()
        ->assertSee('Rekomendasi Buku Serupa')
        ->assertSee('Rekomendasi Satu');
});

it('still renders the book page when the python service is down', function () {
    $book = Book::factory()->create();
    Http::fake(fn () => throw new ConnectionException('down'));

    $this->actingAs(User::factory()->create())
        ->get(route('book.show', $book->slug))
        ->assertOk()
        ->assertSee($book->title)
        ->assertDontSee('Rekomendasi Buku Serupa');
});

it('shows python stats on the admin dashboard', function () {
    Http::fake([
        'python.test/stats' => Http::response([
            'books' => ['total' => 265, 'available' => 260, 'unavailable' => 5],
            'borrows' => ['borrowed' => 4, 'overdue' => 1],
            'popular_books' => [['book_id' => 1, 'title' => 'Dune', 'borrows' => 7]],
        ]),
    ]);

    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get('/')
        ->assertOk()
        ->assertSee('265')
        ->assertSee('Buku Terpopuler')
        ->assertSee('Dune');
});
