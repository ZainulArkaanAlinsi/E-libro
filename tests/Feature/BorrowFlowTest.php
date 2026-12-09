<?php

use App\Models\Book;
use App\Models\Borrow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function admin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

it('lets a user request a book and reserves it', function () {
    $user = User::factory()->create();
    $book = Book::factory()->create();

    $this->actingAs($user)
        ->post(route('borrow.request', $book->id))
        ->assertRedirect(route('dashboard.index'));

    $borrow = Borrow::first();
    expect($borrow->status)->toBe('pending')
        ->and($borrow->user_id)->toBe($user->id)
        ->and($borrow->returned_at)->not->toBeNull()
        ->and($book->fresh()->status)->toBe('unavailable');
});

it('rejects a request for an unavailable book', function () {
    $book = Book::factory()->create(['status' => 'unavailable']);

    $this->actingAs(User::factory()->create())
        ->from(route('dashboard.index'))
        ->post(route('borrow.request', $book->id))
        ->assertSessionHas('error', 'Buku ini sedang tidak tersedia.');

    expect(Borrow::count())->toBe(0);
});

it('runs the full admin flow: accept then return', function () {
    $book = Book::factory()->create();
    $borrow = Borrow::create([
        'user_id' => User::factory()->create()->id,
        'book_id' => $book->id,
    ]);
    $book->update(['status' => 'unavailable']);
    $admin = admin();

    $this->actingAs($admin)->patch(route('borrow.accept'), ['id' => $borrow->id])->assertSessionHas('success');
    expect($borrow->fresh()->status)->toBe('borrowed')
        ->and($book->fresh()->borrow_count)->toBe(1)
        ->and($book->fresh()->status)->toBe('unavailable');

    // Accept kedua tidak boleh menambah borrow_count lagi.
    $this->actingAs($admin)->patch(route('borrow.accept'), ['id' => $borrow->id])->assertSessionHas('error');
    expect($book->fresh()->borrow_count)->toBe(1);

    $this->actingAs($admin)->get(route('dashboard.borrow-list'))->assertOk()->assertSee($book->title);

    $this->actingAs($admin)->patch(route('borrow.return'), ['id' => $borrow->id])->assertSessionHas('success');
    expect($borrow->fresh()->status)->toBe('returned')
        ->and($book->fresh()->status)->toBe('available');
});

it('declining a request makes the book available again', function () {
    $book = Book::factory()->create(['status' => 'unavailable']);
    $borrow = Borrow::create(['user_id' => User::factory()->create()->id, 'book_id' => $book->id]);

    $this->actingAs(admin())->patch(route('borrow.decline'), ['id' => $borrow->id]);

    expect($borrow->fresh()->status)->toBe('rejected')
        ->and($book->fresh()->status)->toBe('available');
});

it('forbids non-admins from approving borrows', function () {
    $borrow = Borrow::create(['user_id' => User::factory()->create()->id, 'book_id' => Book::factory()->create()->id]);

    $this->actingAs(User::factory()->create())
        ->patch(route('borrow.accept'), ['id' => $borrow->id])
        ->assertForbidden();
});

it('shows pending requests on the admin dashboard', function () {
    $book = Book::factory()->create();
    Borrow::create(['user_id' => User::factory()->create()->id, 'book_id' => $book->id, 'returned_at' => now()->addDays(7)]);

    $this->actingAs(admin())->get(route('dashboard.index'))->assertOk()->assertSee($book->title);
});

it('updates a book without re-uploading image and keeping the same title', function () {
    $book = Book::factory()->create(['title' => 'Laskar Pelangi', 'slug' => 'laskar-pelangi']);

    $this->actingAs(admin())->post(route('book.update', $book->slug), [
        'title' => 'Laskar Pelangi',
        'description' => 'Deskripsi baru yang cukup panjang.',
        'page_count' => 300,
        'author' => 'Andrea Hirata',
        'published_year' => 2005,
    ])->assertRedirect(route('book.index'));

    expect($book->fresh()->description)->toBe('Deskripsi baru yang cukup panjang.')
        ->and($book->fresh()->slug)->toBe('laskar-pelangi');
});

it('creates books with unique slugs', function () {
    Storage::fake('public');
    Book::factory()->create(['title' => 'Hello World!', 'slug' => 'hello-world']);

    $this->actingAs(admin())->post(route('book.store'), [
        'title' => 'Hello World',
        'description' => 'Sebuah deskripsi buku.',
        'page_count' => 100,
        'author' => 'Penulis Satu',
        'published_year' => 2020,
        'image' => UploadedFile::fake()->image('cover.jpg'),
    ])->assertRedirect(route('book.index'));

    $book = Book::where('title', 'Hello World')->first();
    expect($book->slug)->toBe('hello-world-2');
    expect(\App\Models\BookCover::where('filename', $book->image)->exists())->toBeTrue();
    $this->get($book->cover_url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
});

it('refuses to delete a book that is being borrowed', function () {
    $book = Book::factory()->create();
    Borrow::create(['user_id' => User::factory()->create()->id, 'book_id' => $book->id, 'status' => 'borrowed']);

    $this->actingAs(admin())->from(route('book.index'))->delete(route('book.delete', $book->slug))
        ->assertSessionHas('error');

    expect(Book::count())->toBe(1);
});

it('deletes a book with only past borrow history', function () {
    $book = Book::factory()->create();
    Borrow::create(['user_id' => User::factory()->create()->id, 'book_id' => $book->id, 'status' => 'returned']);

    $this->actingAs(admin())->delete(route('book.delete', $book->slug))->assertSessionHas('success');

    expect(Book::count())->toBe(0);
});

it('returns 404 for an unknown book slug', function () {
    $this->actingAs(User::factory()->create())->get(route('book.show', 'tidak-ada'))->assertNotFound();
});

it('logs in with valid credentials and shows a clear error otherwise', function () {
    User::factory()->create(['email' => 'a@b.com', 'password' => 'secret123']);

    $this->post(route('login'), ['email' => 'a@b.com', 'password' => 'salah'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->post(route('login'), ['email' => 'a@b.com', 'password' => 'secret123'])
        ->assertRedirect(route('dashboard.index'));
    $this->assertAuthenticated();
});

it('replaces and deletes uploaded covers stored in the database', function () {
    Storage::fake('public');
    $admin = admin();
    $this->actingAs($admin)->post(route('book.store'), [
        'title' => 'Sampul Uji',
        'description' => 'Deskripsi buku.',
        'page_count' => 120,
        'author' => 'Penulis',
        'published_year' => 2021,
        'image' => UploadedFile::fake()->image('a.png'),
    ]);
    $book = Book::where('title', 'Sampul Uji')->first();
    $first = $book->image;

    $this->actingAs($admin)->post(route('book.update', $book->slug), [
        'title' => 'Sampul Uji',
        'description' => 'Deskripsi buku.',
        'page_count' => 120,
        'author' => 'Penulis',
        'published_year' => 2021,
        'image' => UploadedFile::fake()->image('b.png'),
    ]);
    $book->refresh();
    expect($book->image)->not->toBe($first)
        ->and(\App\Models\BookCover::where('filename', $first)->exists())->toBeFalse();
    $this->get(route('cover.show', $first))->assertNotFound();

    $this->actingAs($admin)->delete(route('book.delete', $book->slug));
    expect(\App\Models\BookCover::count())->toBe(0);
});
