<?php

use App\Models\Book;
use App\Models\Borrow;
use App\Models\ReadingSession;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function reviewer(Book $book, string $status = 'returned'): User
{
    $user = User::factory()->create();
    Borrow::create(['user_id' => $user->id, 'book_id' => $book->id, 'status' => $status, 'returned_at' => now()]);

    return $user;
}

it('lets borrowers and online readers review, and keeps one review per member', function () {
    $book = Book::factory()->create();
    $borrower = reviewer($book);

    $this->actingAs($borrower)->post(route('review.store', $book), ['rating' => 4, 'body' => 'Bagus'])
        ->assertRedirect(route('book.show', $book->slug).'#ulasan');
    $this->actingAs($borrower)->post(route('review.store', $book), ['rating' => 2, 'body' => 'Berubah pikiran']);

    $reader = User::factory()->create();
    ReadingSession::create(['user_id' => $reader->id, 'book_id' => $book->id, 'last_opened_at' => now()]);
    $this->actingAs($reader)->post(route('review.store', $book), ['rating' => 5]);

    expect(Review::count())->toBe(2)
        ->and(Review::where('user_id', $borrower->id)->value('rating'))->toBe(2)
        ->and($book->fresh()->rating_count)->toBe(2)
        ->and($book->fresh()->rating_avg)->toBe(3.5);

    $this->get(route('book.show', $book->slug))->assertOk()
        ->assertSee('Berubah pikiran')
        ->assertSee('"aggregateRating"', false)
        ->assertSee('3,5');
});

it('refuses reviews from members who never borrowed or read the book, admins and bad input', function () {
    $book = Book::factory()->create();
    $stranger = User::factory()->create();
    $this->actingAs($stranger)->post(route('review.store', $book), ['rating' => 5])
        ->assertSessionHas('error', 'Ulasan hanya untuk anggota yang pernah meminjam atau membaca buku ini.');

    $pendingOnly = reviewer($book, 'pending');
    $this->actingAs($pendingOnly)->post(route('review.store', $book), ['rating' => 5])->assertSessionHas('error');

    $admin = User::factory()->create(['role' => 'admin']);
    Borrow::create(['user_id' => $admin->id, 'book_id' => $book->id, 'status' => 'returned', 'returned_at' => now()]);
    $this->actingAs($admin)->post(route('review.store', $book), ['rating' => 5])->assertSessionHas('error');

    $ok = reviewer($book);
    $this->actingAs($ok)->post(route('review.store', $book), ['rating' => 6])->assertSessionHasErrors('rating');
    $this->actingAs($ok)->post(route('review.store', $book), ['rating' => 3, 'body' => str_repeat('a', 2001)])->assertSessionHasErrors('body');

    expect(Review::count())->toBe(0);
});

it('lets admins hide reviews, which drops them from the page and the rating', function () {
    $book = Book::factory()->create();
    $this->actingAs(reviewer($book))->post(route('review.store', $book), ['rating' => 1, 'body' => 'Spam promosi']);
    $this->actingAs(reviewer($book))->post(route('review.store', $book), ['rating' => 5, 'body' => 'Keren']);
    $spam = Review::where('rating', 1)->first();

    $member = User::factory()->create();
    $this->actingAs($member)->patch(route('admin.reviews.toggle', $spam))->assertForbidden();
    expect($spam->fresh()->is_hidden)->toBeFalse();

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.reviews'))->assertOk()->assertSee('Spam promosi');
    $this->actingAs($admin)->patch(route('admin.reviews.toggle', $spam))->assertSessionHas('success', 'Ulasan disembunyikan.');

    expect($book->fresh()->rating_count)->toBe(1)->and($book->fresh()->rating_avg)->toBe(5.0);
    $this->get(route('book.show', $book->slug))->assertDontSee('Spam promosi')->assertSee('Keren');
    $this->actingAs($admin)->get(route('admin.reviews', ['status' => 'hidden']))->assertSee('Spam promosi');
});

it('lets members delete only their own review', function () {
    $book = Book::factory()->create();
    $author = reviewer($book);
    $this->actingAs($author)->post(route('review.store', $book), ['rating' => 4]);
    $review = Review::sole();

    $this->actingAs(User::factory()->create())->delete(route('review.destroy', $review))->assertNotFound();
    $this->actingAs($author)->delete(route('review.destroy', $review))->assertSessionHas('success');

    expect(Review::count())->toBe(0)
        ->and($book->fresh()->rating_count)->toBe(0)
        ->and($book->fresh()->rating_avg)->toBeNull();
});

it('sorts the catalogue by rating and shows it on cards', function () {
    $low = Book::factory()->create(['title' => 'Buku Rendah']);
    $high = Book::factory()->create(['title' => 'Buku Tinggi']);
    Book::factory()->create(['title' => 'Buku Tanpa Ulasan']);
    $this->actingAs(reviewer($low))->post(route('review.store', $low), ['rating' => 2]);
    $this->actingAs(reviewer($high))->post(route('review.store', $high), ['rating' => 5]);

    $this->get(route('catalog', ['sort' => 'rating']))->assertOk()
        ->assertSeeInOrder(['Buku Tinggi', 'Buku Rendah'])
        ->assertDontSee('Buku Tanpa Ulasan')
        ->assertSee('rating dari 1 ulasan');
});
