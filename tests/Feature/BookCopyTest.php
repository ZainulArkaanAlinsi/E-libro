<?php

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrow;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['library.loan_days' => 7, 'library.hold_days' => 3, 'library.fine_per_day' => 1000, 'library.lost_book_fee' => 50000]);
    $this->admin = User::factory()->create(['role' => 'admin']);
});

function addCopies($test, Book $book, int $n): void
{
    $test->actingAs($test->admin)->post(route('admin.copies.store', $book), ['quantity' => $n])->assertSessionHas('success');
}

it('gives every new book one copy with a code', function () {
    $book = Book::factory()->create();

    expect($book->copies()->count())->toBe(1)
        ->and($book->copies()->value('code'))->toBe(sprintf('ELB-%06d-01', $book->id))
        ->and($book->availableCopiesCount())->toBe(1);
});

it('lets several members borrow the same title until the copies run out', function () {
    $book = Book::factory()->create();
    addCopies($this, $book, 1);
    [$a, $b, $c] = User::factory()->count(3)->create();

    $this->actingAs($a)->post(route('borrow.request', $book->id))->assertSessionHasNoErrors();
    expect($book->fresh()->status)->toBe('available');

    $this->actingAs($b)->post(route('borrow.request', $book->id));
    expect($book->fresh()->status)->toBe('unavailable')
        ->and(Borrow::pluck('book_copy_id')->unique())->toHaveCount(2);

    $this->actingAs($c)->post(route('borrow.request', $book->id))->assertSessionHas('error', 'Buku ini sedang tidak tersedia.');
    $this->actingAs($c)->post(route('reservation.store', $book))->assertSessionHas('success');

    // Satu eksemplar kembali: langsung disimpan untuk pemesan, bukunya tetap tidak tersedia.
    $loan = Borrow::where('user_id', $a->id)->first();
    $this->actingAs($this->admin)->patch(route('borrow.accept'), ['id' => $loan->id]);
    $this->actingAs($this->admin)->patch(route('borrow.return'), ['id' => $loan->id]);

    $hold = Reservation::where('user_id', $c->id)->first();
    expect($hold->status)->toBe('ready')
        ->and($hold->book_copy_id)->toBe($loan->book_copy_id)
        ->and($book->fresh()->status)->toBe('unavailable');

    $this->actingAs($c)->post(route('borrow.request', $book->id));
    expect(Borrow::where('user_id', $c->id)->value('book_copy_id'))->toBe($loan->book_copy_id);
});

it('does not let a member borrow two copies of the same title', function () {
    $book = Book::factory()->create();
    addCopies($this, $book, 2);
    $member = User::factory()->create();

    $this->actingAs($member)->post(route('borrow.request', $book->id));
    $this->actingAs($member)->post(route('borrow.request', $book->id))
        ->assertSessionHas('error', 'Kamu sedang meminjam atau mengajukan buku ini.');
    expect(Borrow::count())->toBe(1);
});

it('serves the reservation queue when copies are added', function () {
    $book = Book::factory()->create();
    $holder = User::factory()->create();
    $this->actingAs($holder)->post(route('borrow.request', $book->id));
    $waiting = User::factory()->create();
    $this->actingAs($waiting)->post(route('reservation.store', $book))->assertSessionHas('success');

    addCopies($this, $book, 1);

    expect(Reservation::where('user_id', $waiting->id)->value('status'))->toBe('ready')
        ->and($waiting->notifications()->first()->data['kind'])->toBe('reservation_ready');
});

it('keeps the queue when one of several copies is lost, cancels it when the last one is', function () {
    $book = Book::factory()->create();
    addCopies($this, $book, 1);
    [$a, $b, $waiting] = User::factory()->count(3)->create();
    $this->actingAs($a)->post(route('borrow.request', $book->id));
    $this->actingAs($b)->post(route('borrow.request', $book->id));
    $this->actingAs($waiting)->post(route('reservation.store', $book));
    Borrow::query()->update(['status' => 'borrowed']);

    $first = Borrow::where('user_id', $a->id)->first();
    $this->actingAs($this->admin)->patch(route('borrow.lost'), ['id' => $first->id]);
    expect(BookCopy::find($first->book_copy_id)->condition)->toBe('lost')
        ->and(Reservation::where('user_id', $waiting->id)->value('status'))->toBe('waiting');

    $second = Borrow::where('user_id', $b->id)->first();
    $this->actingAs($this->admin)->patch(route('borrow.lost'), ['id' => $second->id]);
    expect(Reservation::where('user_id', $waiting->id)->value('status'))->toBe('cancelled')
        ->and($book->fresh()->status)->toBe('unavailable');
});

it('withdraws only idle copies and can put them back', function () {
    $book = Book::factory()->create();
    addCopies($this, $book, 1);
    $member = User::factory()->create();
    $this->actingAs($member)->post(route('borrow.request', $book->id));
    $used = Borrow::first()->book_copy_id;
    $idle = $book->copies()->whereKeyNot($used)->value('id');

    $this->actingAs($this->admin)->patch(route('admin.copies.update', $used), ['condition' => 'withdrawn'])
        ->assertSessionHas('error', 'Eksemplar ini sedang dipinjam atau disimpan untuk pemesan.');

    $this->actingAs($this->admin)->patch(route('admin.copies.update', $idle), ['condition' => 'withdrawn'])->assertSessionHas('success');
    expect($book->fresh()->status)->toBe('unavailable');

    $this->actingAs($this->admin)->patch(route('admin.copies.update', $idle), ['condition' => 'circulating']);
    expect($book->fresh()->status)->toBe('available');

    $this->actingAs($member)->post(route('admin.copies.store', $book), ['quantity' => 1])->assertForbidden();
    $this->actingAs($this->admin)->get(route('book.edit', $book->slug))->assertOk()->assertSee('Eksemplar')->assertSee(sprintf('ELB-%06d-02', $book->id));
});

it('creates the requested number of copies with a new book', function () {
    Storage::fake('public');

    $this->actingAs($this->admin)->post(route('book.store'), [
        'title' => 'Buku Tiga Eksemplar',
        'description' => 'Deskripsi buku uji.',
        'page_count' => 90,
        'author' => 'Penulis Uji',
        'published_year' => 2022,
        'copies' => 3,
        'image' => UploadedFile::fake()->image('c.jpg'),
    ])->assertRedirect(route('book.index'));

    $book = Book::where('title', 'Buku Tiga Eksemplar')->firstOrFail();
    expect($book->copies()->count())->toBe(3)
        ->and($book->availableCopiesCount())->toBe(3)
        ->and($book->copies()->pluck('code')->all())->toEqualCanonicalizing([
            sprintf('ELB-%06d-01', $book->id), sprintf('ELB-%06d-02', $book->id), sprintf('ELB-%06d-03', $book->id),
        ]);

    $this->actingAs($this->admin)->post(route('book.store'), [
        'title' => 'Terlalu Banyak', 'description' => 'Deskripsi buku uji.', 'page_count' => 90,
        'author' => 'Penulis Uji', 'published_year' => 2022, 'copies' => 51,
        'image' => UploadedFile::fake()->image('c.jpg'),
    ])->assertSessionHasErrors(['copies' => 'Jumlah eksemplar harus antara 1 dan 50.']);
});
