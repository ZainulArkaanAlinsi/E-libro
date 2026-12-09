<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function publicDomainBook(array $attributes = []): Book
{
    return Book::factory()->create($attributes + [
        'access_type' => Book::ACCESS_PUBLIC_DOMAIN,
        'ia_identifier' => 'frankensteinormo00shel_8',
    ]);
}

it('serves the public homepage, catalog and book page without login', function () {
    $category = Category::create(['name' => 'Classics', 'slug' => 'classics']);
    $book = Book::factory()->create(['title' => 'Kitab Terbuka', 'slug' => 'kitab-terbuka', 'category_id' => $category->id]);

    $this->get('/')->assertOk()->assertSee('Kitab Terbuka');
    $this->get(route('catalog'))->assertOk()->assertSee('Kitab Terbuka');
    $this->get(route('catalog.category', 'classics'))->assertOk()->assertSee('Kitab Terbuka');
    $this->get(route('book.show', $book->slug))
        ->assertOk()
        ->assertSee('<title>Kitab Terbuka — '.e($book->author).' | ', false)
        ->assertSee('<link rel="canonical" href="'.route('book.show', $book->slug).'">', false)
        ->assertSee('"@type":"Book"', false)
        ->assertSee('Masuk untuk meminjam');
});

it('searches the catalog case-insensitively by title or author', function () {
    Book::factory()->create(['title' => 'Bumi Manusia', 'author' => 'Pramoedya Ananta Toer']);
    Book::factory()->create(['title' => 'Lain Cerita']);

    $this->get(route('catalog', ['q' => 'bumi']))->assertOk()->assertSee('Bumi Manusia')->assertDontSee('Lain Cerita');
    $this->get(route('catalog', ['q' => 'PRAMOEDYA']))->assertOk()->assertSee('Bumi Manusia');
});

it('hides unpublished books from the catalog, book page and sitemap', function () {
    $hidden = Book::factory()->create(['title' => 'Draf Rahasia', 'is_published' => false]);

    $this->get(route('catalog'))->assertDontSee('Draf Rahasia');
    $this->get(route('book.show', $hidden->slug))->assertNotFound();
    $this->get(route('sitemap'))->assertOk()->assertDontSee($hidden->slug);
});

it('lets anyone read a public domain book but blocks physical-only books', function () {
    $free = publicDomainBook();
    $physical = Book::factory()->create();

    $this->get(route('read', $free->slug))->assertOk()->assertSee('archive.org/embed/frankensteinormo00shel_8', false);
    $this->get(route('read', $physical->slug))->assertForbidden();
});

it('records continue-reading for members only', function () {
    $book = publicDomainBook();
    $user = User::factory()->create();

    $this->get(route('read', $book->slug))->assertOk();
    $this->assertDatabaseCount('reading_sessions', 0);

    $this->actingAs($user)->get(route('read', $book->slug))->assertOk();
    $this->assertDatabaseHas('reading_sessions', ['user_id' => $user->id, 'book_id' => $book->id]);
});

it('publishes a valid sitemap and robots file', function () {
    $book = Book::factory()->create();

    $sitemap = $this->get(route('sitemap'))->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    $xml = simplexml_load_string($sitemap->getContent());
    expect($xml)->not->toBeFalse();
    $sitemap->assertSee(route('book.show', $book->slug))->assertDontSee('/admin');

    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('Sitemap: '.route('sitemap'));
});

it('marks private pages as noindex', function () {
    $this->get(route('sign-in-form'))->assertSee('content="noindex,follow"', false);
    $this->actingAs(User::factory()->create())->get(route('member.borrows'))->assertSee('content="noindex,nofollow"', false);
});

it('protects member and admin areas', function () {
    $this->get(route('member.borrows'))->assertRedirect(route('sign-in-form'));
    $this->actingAs(User::factory()->create())->get(route('book.index'))->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('book.index'))->assertOk();
});

it('toggles favorites for members', function () {
    $user = User::factory()->create();
    $book = Book::factory()->create(['title' => 'Favoritku']);

    $this->actingAs($user)->post(route('favorite.toggle', $book))->assertSessionHas('success', 'Ditambahkan ke favorit');
    $this->actingAs($user)->get(route('member.favorites'))->assertSee('Favoritku');
    $this->actingAs($user)->post(route('favorite.toggle', $book))->assertSessionHas('success', 'Dihapus dari favorit');
});

it('keeps legacy URLs working', function () {
    $book = Book::factory()->create();

    $this->get('/book')->assertRedirect('/catalog');
    $this->get('/borrow/'.$book->slug)->assertRedirect(route('book.show', $book->slug));
});

it('rejects a public domain book without an Internet Archive identifier', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->post(route('book.store'), [
            'title' => 'Tanpa Sumber', 'description' => 'Deskripsi cukup panjang.', 'page_count' => 100,
            'author' => 'Anonim', 'published_year' => 1900, 'access_type' => Book::ACCESS_PUBLIC_DOMAIN,
        ])
        ->assertSessionHasErrors('ia_identifier');
});

it('does not let members borrow or favorite unpublished books', function () {
    $user = User::factory()->create();
    $draft = Book::factory()->create(['is_published' => false]);

    $this->actingAs($user)->post(route('borrow.request', $draft->id))->assertSessionHas('error', 'Buku tidak ditemukan.');
    expect($draft->fresh()->status)->toBe(Book::STATUS_AVAILABLE);
    $this->actingAs($user)->post(route('favorite.toggle', $draft))->assertNotFound();
});

it('treats % and _ in search terms literally', function () {
    Book::factory()->create(['title' => '100% Indonesia']);
    Book::factory()->create(['title' => 'Seratus Persen']);

    $this->get(route('catalog', ['q' => '100%']))->assertSee('100% Indonesia')->assertDontSee('Seratus Persen');
    $this->get(route('catalog', ['q' => '%']))->assertSee('100% Indonesia')->assertDontSee('Seratus Persen');
});

it('lets admins search members', function () {
    User::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.com']);
    User::factory()->create(['name' => 'Budi', 'email' => 'budi@example.com']);

    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get(route('admin.members', ['q' => 'siti']))
        ->assertOk()->assertSee('Siti Aminah')->assertDontSee('budi@example.com');
});

it('shows validation errors in Indonesian', function () {
    User::factory()->create(['email' => 'ada@contoh.id']);

    $this->post(route('register'), ['name' => 'Ad', 'email' => 'ada@contoh.id', 'password' => '123', 'password_confirmation' => 'beda'])
        ->assertSessionHasErrors([
            'name' => 'Nama minimal 3 karakter.',
            'email' => 'Email sudah dipakai.',
            'password' => 'Kata sandi minimal 6 karakter.',
        ]);
});
