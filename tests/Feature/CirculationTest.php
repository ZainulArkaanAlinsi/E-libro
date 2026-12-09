<?php

use App\Models\Book;
use App\Models\Borrow;
use App\Models\FinePayment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'library.loan_days' => 7,
        'library.fine_per_day' => 1000,
        'library.lost_book_fee' => 50000,
        'library.hold_days' => 3,
        'library.max_active_reservations' => 3,
    ]);
});

function circulationAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

/** Buku yang sedang dipinjam anggota lain. */
function borrowedBook(?User $holder = null, array $borrow = []): array
{
    $book = Book::factory()->create(['status' => 'unavailable']);
    $loan = Borrow::create(array_merge([
        'user_id' => ($holder ?? User::factory()->create())->id,
        'book_id' => $book->id,
        'status' => 'borrowed',
        'returned_at' => now()->addDays(7),
    ], $borrow));
    if ($loan->status === 'lost') {
        // Buku hilang = eksemplarnya keluar dari sirkulasi.
        $book->copies()->update(['condition' => 'lost']);
    }

    return [$book, $loan];
}

it('queues a reservation for a borrowed book', function () {
    [$book] = borrowedBook();
    $member = User::factory()->create();

    $this->actingAs($member)->post(route('reservation.store', $book))->assertSessionHas('success');
    $this->actingAs($member)->post(route('reservation.store', $book))->assertSessionHas('error', 'Kamu sudah memesan buku ini.');

    expect(Reservation::where('user_id', $member->id)->get())->toHaveCount(1)
        ->and(Reservation::first()->status)->toBe('waiting');
});

it('refuses reservations for available, lost or own books and caps active reservations', function () {
    $member = User::factory()->create();

    $available = Book::factory()->create();
    $this->actingAs($member)->post(route('reservation.store', $available))
        ->assertSessionHas('error', 'Buku ini sedang tersedia. Ajukan pinjam langsung.');

    [$lost] = borrowedBook(null, ['status' => 'lost']);
    $this->actingAs($member)->post(route('reservation.store', $lost))
        ->assertSessionHas('error', 'Buku ini sedang tidak dalam sirkulasi, jadi belum bisa dipesan.');

    [$mine] = borrowedBook($member);
    $this->actingAs($member)->post(route('reservation.store', $mine))
        ->assertSessionHas('error', 'Kamu sedang meminjam atau mengajukan buku ini.');

    foreach (range(1, 3) as $i) {
        [$book] = borrowedBook();
        $this->actingAs($member)->post(route('reservation.store', $book))->assertSessionHas('success');
    }
    [$fourth] = borrowedBook();
    $this->actingAs($member)->post(route('reservation.store', $fourth))
        ->assertSessionHas('error', 'Batas reservasi aktif tercapai (3 buku).');

    expect(Reservation::count())->toBe(3);
});

it('holds a returned book for the first reserver only', function () {
    [$book, $loan] = borrowedBook();
    $first = User::factory()->create();
    $second = User::factory()->create();
    $this->actingAs($first)->post(route('reservation.store', $book));
    $this->actingAs($second)->post(route('reservation.store', $book));

    $this->actingAs(circulationAdmin())->patch(route('borrow.return'), ['id' => $loan->id])->assertSessionHas('success');

    $hold = Reservation::where('user_id', $first->id)->first();
    expect($hold->status)->toBe('ready')
        ->and($hold->expires_at->isFuture())->toBeTrue()
        ->and($book->fresh()->status)->toBe('unavailable')
        ->and(Reservation::where('user_id', $second->id)->first()->status)->toBe('waiting');

    // Orang lain tidak bisa menyerobot buku yang sedang disimpan.
    $this->actingAs(User::factory()->create())->post(route('borrow.request', $book->id))
        ->assertSessionHas('error', 'Buku ini sedang tidak tersedia.');

    $this->actingAs($first)->post(route('borrow.request', $book->id))->assertRedirect(route('dashboard.index'));
    expect($hold->fresh()->status)->toBe('fulfilled')
        ->and(Borrow::where('user_id', $first->id)->first()->status)->toBe('pending');
});

it('passes an expired hold to the next reserver, then frees the book', function () {
    [$book, $loan] = borrowedBook();
    $first = User::factory()->create();
    $second = User::factory()->create();
    $this->actingAs($first)->post(route('reservation.store', $book));
    $this->actingAs($second)->post(route('reservation.store', $book));
    $this->actingAs(circulationAdmin())->patch(route('borrow.return'), ['id' => $loan->id]);

    $this->travel(4)->days();
    $this->get(route('book.show', $book->slug))->assertOk();

    expect(Reservation::where('user_id', $first->id)->first()->status)->toBe('expired')
        ->and(Reservation::where('user_id', $second->id)->first()->status)->toBe('ready');

    // Pemesan yang sudah kedaluwarsa tidak bisa lagi mengambil buku.
    $this->actingAs($first)->post(route('borrow.request', $book->id))->assertSessionHas('error', 'Buku ini sedang tidak tersedia.');

    $this->travel(4)->days();
    $this->get(route('book.show', $book->slug))->assertOk();
    expect(Reservation::where('user_id', $second->id)->first()->status)->toBe('expired')
        ->and($book->fresh()->status)->toBe('available');
});

it('cancelling a ready reservation passes the book on', function () {
    [$book, $loan] = borrowedBook();
    $first = User::factory()->create();
    $this->actingAs($first)->post(route('reservation.store', $book));
    $this->actingAs(circulationAdmin())->patch(route('borrow.return'), ['id' => $loan->id]);
    $hold = Reservation::first();

    $this->actingAs(User::factory()->create())->delete(route('reservation.destroy', $hold))->assertForbidden();

    $this->actingAs($first)->delete(route('reservation.destroy', $hold))->assertSessionHas('success');
    expect($hold->fresh()->status)->toBe('cancelled')
        ->and($book->fresh()->status)->toBe('available');
});

it('declining a request hands the book to the queue', function () {
    $book = Book::factory()->create(['status' => 'unavailable']);
    $pending = Borrow::create(['user_id' => User::factory()->create()->id, 'book_id' => $book->id, 'returned_at' => now()->addDays(7)]);
    $reserver = User::factory()->create();
    $this->actingAs($reserver)->post(route('reservation.store', $book))->assertSessionHas('success');

    $this->actingAs(circulationAdmin())->patch(route('borrow.decline'), ['id' => $pending->id]);

    expect(Reservation::first()->status)->toBe('ready')
        ->and($book->fresh()->status)->toBe('unavailable');
});

it('charges a late fine per calendar day on return', function () {
    [$book, $loan] = borrowedBook(null, ['returned_at' => now()->subDays(3)]);

    $this->actingAs(circulationAdmin())->patch(route('borrow.return'), ['id' => $loan->id])
        ->assertSessionHas('success', 'Buku dikembalikan. Denda keterlambatan Rp3.000 dicatat.');

    $loan->refresh();
    expect($loan->fine_amount)->toBe(3000)
        ->and($loan->closed_at)->not->toBeNull()
        ->and($loan->hasUnsettledFine())->toBeTrue()
        ->and($book->fresh()->status)->toBe('available');
});

it('charges nothing for an on-time return', function () {
    [, $loan] = borrowedBook(null, ['returned_at' => now()->addDay()]);

    $this->actingAs(circulationAdmin())->patch(route('borrow.return'), ['id' => $loan->id])
        ->assertSessionHas('success', 'Buku dicatat kembali.');

    expect($loan->fresh()->fine_amount)->toBe(0);
});

it('charges the replacement fee plus late days for a lost book and clears its queue', function () {
    [$book, $loan] = borrowedBook(null, ['returned_at' => now()->subDays(2)]);
    $reserver = User::factory()->create();
    $this->actingAs($reserver)->post(route('reservation.store', $book));

    $this->actingAs(circulationAdmin())->patch(route('borrow.lost'), ['id' => $loan->id]);

    expect($loan->fresh()->fine_amount)->toBe(52000)
        ->and(Reservation::first()->status)->toBe('cancelled')
        ->and($book->fresh()->status)->toBe('unavailable');
});

it('blocks borrowing and reserving until fines are settled', function () {
    $member = User::factory()->create();
    Borrow::create([
        'user_id' => $member->id,
        'book_id' => Book::factory()->create()->id,
        'status' => 'returned',
        'returned_at' => now()->subDays(5),
        'closed_at' => now(),
        'fine_amount' => 5000,
    ]);
    $available = Book::factory()->create();
    [$borrowed] = borrowedBook();
    $blocked = 'Lunasi denda terlebih dahulu sebelum meminjam atau memesan buku.';

    $this->actingAs($member)->post(route('borrow.request', $available->id))->assertSessionHas('error', $blocked);
    $this->actingAs($member)->post(route('reservation.store', $borrowed))->assertSessionHas('error', $blocked);
    $this->actingAs($member)->get(route('member.borrows'))->assertOk()->assertSee('Rp5.000')->assertSee('belum lunas');

    $fine = Borrow::where('fine_amount', '>', 0)->first();
    $this->actingAs($member)->patch(route('admin.fines.settle', $fine), ['settlement' => 'paid'])->assertForbidden();

    $admin = circulationAdmin();
    $this->actingAs($admin)->get(route('admin.fines'))->assertOk()->assertSee('Rp5.000')->assertSee($member->email);
    $this->actingAs($admin)->patch(route('admin.fines.settle', $fine), ['settlement' => 'paid'])->assertSessionHas('success');
    $this->actingAs($admin)->patch(route('admin.fines.settle', $fine), ['settlement' => 'waived'])->assertSessionHas('error');

    expect($fine->fresh()->fine_settlement)->toBe('paid');
    $this->actingAs($member)->post(route('borrow.request', $available->id))->assertRedirect(route('dashboard.index'));
});

it('blocks new borrows while a loan is overdue', function () {
    $member = User::factory()->create();
    borrowedBook($member, ['returned_at' => now()->subDay()]);

    $this->actingAs($member)->post(route('borrow.request', Book::factory()->create()->id))
        ->assertSessionHas('error', 'Kembalikan buku yang terlambat terlebih dahulu.');
});

it('refuses to delete a book with an unsettled fine', function () {
    $book = Book::factory()->create();
    Borrow::create(['user_id' => User::factory()->create()->id, 'book_id' => $book->id, 'status' => 'returned', 'fine_amount' => 2000]);

    $this->actingAs(circulationAdmin())->from(route('book.index'))->delete(route('book.delete', $book->slug))
        ->assertSessionHas('error');

    expect(Book::count())->toBe(1);
});

it('shows reservation controls on the book page and the admin pages', function () {
    [$book] = borrowedBook();
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('book.show', $book->slug))->assertOk()->assertSee('Pesan buku ini');
    $this->actingAs($member)->post(route('reservation.store', $book));
    $this->actingAs($member)->get(route('book.show', $book->slug))->assertOk()->assertSee('Kamu antrean ke-1');
    $this->get(route('member.borrows'))->assertOk()->assertSee('Antrean ke-1');

    $admin = circulationAdmin();
    $this->actingAs($admin)->get(route('admin.reservations'))->assertOk()->assertSee($book->title)->assertSee($member->email);
    $this->actingAs($admin)->get(route('dashboard.index'))->assertOk()->assertSee('Reservasi aktif')->assertSee('Denda belum lunas');
});

it('counts late days in the library timezone, not UTC', function () {
    // Tenggat 10 Des 18:00 WIB; dikembalikan 11 Des 05:00 WIB (= 10 Des 22:00 UTC) → 1 hari.
    $loan = new Borrow([
        'status' => 'returned',
        'returned_at' => \Illuminate\Support\Carbon::parse('2026-12-10 11:00:00', 'UTC'),
        'closed_at' => \Illuminate\Support\Carbon::parse('2026-12-10 22:00:00', 'UTC'),
    ]);

    expect($loan->overdueDays())->toBe(1);
});

it('does not block a member on the due day itself', function () {
    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-10 03:00:00', 'UTC')); // 10:00 WIB
    $member = User::factory()->create();
    borrowedBook($member, ['returned_at' => now()->subHour()]); // tenggat tadi pagi, hari yang sama

    $this->actingAs($member)->post(route('borrow.request', Book::factory()->create()->id))
        ->assertRedirect(route('dashboard.index'));
});

it('lets a member pay all unsettled fines through the demo gateway', function () {
    $member = User::factory()->create();
    [, $late] = borrowedBook($member, ['status' => 'returned', 'fine_amount' => 3000]);
    [, $lost] = borrowedBook($member, ['status' => 'lost', 'fine_amount' => 52000]);
    borrowedBook($member, ['status' => 'returned', 'fine_amount' => 1000, 'fine_settled_at' => now(), 'fine_settlement' => 'waived']);

    $this->actingAs($member)->post(route('fine-payment.store'), ['method' => 'qris'])->assertRedirect();
    $payment = FinePayment::sole();
    expect($payment->amount)->toBe(55000)->and($payment->status)->toBe('pending');

    // Mengajukan lagi memakai tagihan yang sama, bukan membuat baru.
    $this->actingAs($member)->post(route('fine-payment.store'), ['method' => 'va'])
        ->assertRedirect(route('fine-payment.show', $payment));
    expect(FinePayment::count())->toBe(1)->and($payment->fresh()->method)->toBe('va');

    $this->actingAs($member)->get(route('fine-payment.show', $payment))->assertOk()->assertSee('Mode demo')->assertSee('Rp55.000');

    $this->actingAs($member)->post(route('fine-payment.pay', $payment))->assertSessionHas('success', 'Pembayaran berhasil. Denda lunas.');

    expect($payment->fresh()->status)->toBe('paid')
        ->and($late->fresh()->fine_settlement)->toBe('paid')
        ->and($late->fresh()->fine_payment_id)->toBe($payment->id)
        ->and($lost->fresh()->fine_settled_at)->not->toBeNull()
        ->and($member->unsettledFineTotal())->toBe(0)
        ->and($member->circulationBlockReason())->toBeNull();

    // Dibayar dua kali tidak mengubah apa pun.
    $this->actingAs($member)->post(route('fine-payment.pay', $payment))->assertSessionHas('error', 'Tagihan ini sudah tidak aktif.');
    $this->actingAs($member)->get(route('member.borrows'))->assertOk()->assertSee($payment->reference);
});

it('keeps fine payments private and refuses empty bills', function () {
    $member = User::factory()->create();
    $this->actingAs($member)->post(route('fine-payment.store'), ['method' => 'va'])
        ->assertSessionHas('error', 'Tidak ada denda yang perlu dibayar.');
    $this->actingAs($member)->post(route('fine-payment.store'), ['method' => 'cash'])->assertSessionHasErrors('method');

    borrowedBook($member, ['status' => 'returned', 'fine_amount' => 2000]);
    $this->actingAs($member)->post(route('fine-payment.store'), ['method' => 'va']);
    $payment = FinePayment::sole();

    $other = User::factory()->create();
    $this->actingAs($other)->get(route('fine-payment.show', $payment))->assertNotFound();
    $this->actingAs($other)->post(route('fine-payment.pay', $payment))->assertNotFound();
    expect($payment->fresh()->status)->toBe('pending');

    $this->actingAs($member)->post(route('fine-payment.cancel', $payment))->assertSessionHas('success', 'Tagihan dibatalkan.');
    $this->actingAs($member)->post(route('fine-payment.pay', $payment))->assertSessionHas('error', 'Tagihan ini sudah tidak aktif.');
    expect($member->unsettledFineTotal())->toBe(2000);
});

it('updates a pending bill when the librarian waives a fine meanwhile', function () {
    $member = User::factory()->create();
    [, $a] = borrowedBook($member, ['status' => 'returned', 'fine_amount' => 2000]);
    borrowedBook($member, ['status' => 'returned', 'fine_amount' => 5000]);
    $this->actingAs($member)->post(route('fine-payment.store'), ['method' => 'va']);
    $payment = FinePayment::sole();

    $this->actingAs(circulationAdmin())->patch(route('admin.fines.settle', $a), ['settlement' => 'waived']);

    $this->actingAs($member)->get(route('fine-payment.show', $payment))->assertOk()->assertSee('Rp5.000');
    $this->actingAs($member)->post(route('fine-payment.pay', $payment));

    expect($payment->fresh()->amount)->toBe(5000)
        ->and($a->fresh()->fine_settlement)->toBe('waived');
});

it('shows times in library time while storing them in UTC', function () {
    config(['library.timezone' => 'Asia/Jakarta']);
    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-08 22:37:00', 'UTC'));

    $member = User::factory()->create();
    borrowedBook($member, ['status' => 'returned', 'fine_amount' => 2000]);
    $this->actingAs($member)->post(route('fine-payment.store'), ['method' => 'va']);
    $payment = FinePayment::sole();
    $this->actingAs($member)->post(route('fine-payment.pay', $payment));

    expect($payment->fresh()->reference)->toStartWith('DND-261209-')
        ->and($payment->fresh()->paid_at->getTimezone()->getName())->toBe('UTC');
    $this->actingAs($member)->get(route('fine-payment.show', $payment))
        ->assertSee('09 Des 2026, 05:37 WIB');
});

it('labels a loan late only from the day after the due date in library time', function () {
    config(['library.timezone' => 'Asia/Jakarta']);
    $member = User::factory()->create();
    // Tenggat 10:00 UTC = 17:00 WIB; pukul 16:00 UTC (23:00 WIB) masih hari tenggat.
    [, $loan] = borrowedBook($member, ['returned_at' => \Illuminate\Support\Carbon::parse('2026-12-08 10:00:00', 'UTC')]);

    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-08 16:00:00', 'UTC'));
    expect($loan->fresh()->isOverdue())->toBeFalse();
    $this->actingAs($member)->get(route('member.borrows'))->assertDontSee('Terlambat');

    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-08 17:30:00', 'UTC'));
    expect($loan->fresh()->isOverdue())->toBeTrue();
    $this->actingAs($member)->get(route('member.borrows'))->assertSee('Terlambat');
});
