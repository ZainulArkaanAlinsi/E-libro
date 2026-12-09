<?php

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'library.timezone' => 'Asia/Jakarta',
        'library.loan_days' => 7,
        'library.fine_per_day' => 1000,
        'library.hold_days' => 3,
        'library.max_renewals' => 1,
    ]);
});

function activeLoan(?User $member = null, array $attrs = []): Borrow
{
    $book = Book::factory()->create(['status' => 'unavailable']);

    return Borrow::create(array_merge([
        'user_id' => ($member ?? User::factory()->create())->id,
        'book_id' => $book->id,
        'status' => 'borrowed',
        'returned_at' => now()->addDays(3),
    ], $attrs));
}

it('renews a loan once by the loan period', function () {
    $member = User::factory()->create();
    $loan = activeLoan($member);
    $due = $loan->returned_at->copy();

    $this->actingAs($member)->post(route('borrow.renew', $loan))->assertSessionHas('success');
    expect($loan->fresh()->returned_at->equalTo($due->copy()->addDays(7)))->toBeTrue()
        ->and($loan->fresh()->renewal_count)->toBe(1);

    $this->actingAs($member)->post(route('borrow.renew', $loan))
        ->assertSessionHas('error', 'Batas perpanjangan pinjaman ini sudah tercapai.');
    expect($loan->fresh()->renewal_count)->toBe(1);
});

it('refuses to renew when someone reserved the book, the loan is late, or fines are unpaid', function () {
    $member = User::factory()->create();

    $reserved = activeLoan($member);
    Reservation::create(['user_id' => User::factory()->create()->id, 'book_id' => $reserved->book_id]);
    $this->actingAs($member)->post(route('borrow.renew', $reserved))
        ->assertSessionHas('error', 'Buku ini sudah dipesan anggota lain, jadi tidak bisa diperpanjang.');

    $other = User::factory()->create();
    $late = activeLoan($other, ['returned_at' => now()->subDays(2)]);
    $this->actingAs($other)->post(route('borrow.renew', $late))
        ->assertSessionHas('error', 'Kembalikan buku yang terlambat terlebih dahulu.');

    $third = User::factory()->create();
    $loan = activeLoan($third);
    activeLoan($third, ['status' => 'returned', 'fine_amount' => 2000]);
    $this->actingAs($third)->post(route('borrow.renew', $loan))
        ->assertSessionHas('error', 'Lunasi denda terlebih dahulu sebelum meminjam atau memesan buku.');

    expect($reserved->fresh()->renewal_count + $late->fresh()->renewal_count + $loan->fresh()->renewal_count)->toBe(0);
});

it('does not let a member renew someone else\'s loan', function () {
    $loan = activeLoan();
    $this->actingAs(User::factory()->create())->post(route('borrow.renew', $loan))->assertNotFound();
    expect($loan->fresh()->renewal_count)->toBe(0);
});

it('notifies members about approvals, rejections, fines and ready reservations', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $member = User::factory()->create();
    $waiting = User::factory()->create();

    $pending = activeLoan($member, ['status' => 'pending']);
    $this->actingAs($admin)->patch(route('borrow.accept'), ['id' => $pending->id]);

    $rejected = activeLoan($member, ['status' => 'pending']);
    $this->actingAs($admin)->patch(route('borrow.decline'), ['id' => $rejected->id]);

    $late = activeLoan($member, ['returned_at' => now()->subDays(3)]);
    Reservation::create(['user_id' => $waiting->id, 'book_id' => $late->book_id]);
    $this->actingAs($admin)->patch(route('borrow.return'), ['id' => $late->id]);

    expect($member->notifications()->pluck('data')->pluck('kind')->sort()->values()->all())
        ->toBe(['borrow_accepted', 'borrow_rejected', 'fine_recorded'])
        ->and($waiting->notifications()->first()->data['kind'])->toBe('reservation_ready');
});

it('sends one due reminder per loan, in library time, when the member visits', function () {
    $this->travelTo(Carbon::parse('2026-12-09 01:00:00', 'UTC')); // 08:00 WIB
    $member = User::factory()->create();
    $tomorrow = activeLoan($member, ['returned_at' => Carbon::parse('2026-12-10 03:00:00', 'UTC')]);
    activeLoan($member, ['returned_at' => Carbon::parse('2026-12-14 03:00:00', 'UTC')]);

    $this->actingAs($member)->get(route('dashboard.index'))->assertOk();
    \Illuminate\Support\Facades\Cache::flush();
    $this->actingAs($member)->get(route('dashboard.index'))->assertOk();

    $notes = $member->notifications()->get();
    expect($notes)->toHaveCount(1)
        ->and($notes->first()->data['title'])->toBe('Tenggat pengembalian besok')
        ->and($tomorrow->fresh()->due_reminder_sent_at)->not->toBeNull();

    // Diperpanjang: tenggat baru boleh diingatkan lagi nanti.
    $this->actingAs($member)->post(route('borrow.renew', $tomorrow));
    expect($tomorrow->fresh()->due_reminder_sent_at)->toBeNull();
});

it('shows the bell, lists notifications and only follows internal links', function () {
    $member = User::factory()->create();
    $member->notify(new \App\Notifications\LibraryNotice('test', 'Halo', 'Isi', route('member.borrows')));
    $member->notify(new \App\Notifications\LibraryNotice('test', 'Luar', 'Isi', 'https://evil.example/x'));

    $this->actingAs($member)->get(route('home'))->assertSee('2 belum dibaca');
    $this->actingAs($member)->get(route('notifications.index'))->assertOk()->assertSee('Halo')->assertSee('Luar');

    $internal = $member->notifications()->where('data->title', 'Halo')->first();
    $external = $member->notifications()->where('data->title', 'Luar')->first();
    $this->actingAs($member)->get(route('notifications.open', $internal->id))->assertRedirect(route('member.borrows'));
    $this->actingAs($member)->get(route('notifications.open', $external->id))->assertRedirect(route('notifications.index'));
    expect($member->unreadNotifications()->count())->toBe(0);

    $stranger = User::factory()->create();
    $this->actingAs($stranger)->get(route('notifications.open', $internal->id))->assertNotFound();
});

it('runs the daily tasks from the cron endpoint at most once per window', function () {
    $member = User::factory()->create();
    $book = Book::factory()->create();
    Borrow::create([
        'user_id' => $member->id, 'book_id' => $book->id, 'status' => Borrow::STATUS_BORROWED,
        'borrowed_at' => now()->subDays(13), 'returned_at' => now()->addDay(),
    ]);

    $this->get(route('cron.daily'))->assertOk()->assertJson(['ran' => true, 'reminders_sent' => 1]);
    $this->get(route('cron.daily'))->assertOk()->assertJson(['ran' => false]);

    expect($member->notifications()->count())->toBe(1);
});

it('emails notices only when mail notifications are enabled', function () {
    \Illuminate\Support\Facades\Notification::fake();
    $member = User::factory()->create();
    $notice = new \App\Notifications\LibraryNotice('test', 'Judul', 'Isi', '/my/borrows');

    config(['library.mail_notifications' => false]);
    app(\App\Services\Circulation::class)->notify($member->id, $notice);
    app()->terminate();
    \Illuminate\Support\Facades\Notification::assertSentTo($member, \App\Notifications\LibraryNotice::class,
        fn ($n, array $channels) => $channels === ['database']);
    \Illuminate\Support\Facades\Notification::assertCount(1);

    config(['library.mail_notifications' => true]);
    app(\App\Services\Circulation::class)->notify($member->id, $notice);
    app()->terminate();
    \Illuminate\Support\Facades\Notification::assertSentTo($member, \App\Notifications\LibraryNotice::class,
        fn ($n, array $channels) => $channels === ['mail']);
});

it('renders the notice email in Indonesian with an absolute link', function () {
    $member = User::factory()->create(['name' => 'Sari']);
    $mail = (new \App\Notifications\LibraryNotice('due_soon', 'Tenggat besok', 'Kembalikan buku besok.', '/my/borrows'))->toMail($member);
    $html = (string) $mail->render();

    expect($mail->subject)->toContain('Tenggat besok')
        ->and($html)->toContain('Halo, Sari')
        ->and($html)->toContain('Kembalikan buku besok.')
        ->and($html)->toContain(url('/my/borrows'))
        ->and($html)->toContain('salin dan tempel alamat berikut');
});
