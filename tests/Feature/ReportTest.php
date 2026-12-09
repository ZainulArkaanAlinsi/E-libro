<?php

use App\Models\Book;
use App\Models\Borrow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['library.timezone' => 'Asia/Jakarta']);
    $this->travelTo(Carbon::parse('2026-12-20 03:00:00', 'UTC'));
});

function reportLoan(array $attrs): Borrow
{
    $borrow = Borrow::create(array_merge([
        'user_id' => User::factory()->create()->id,
        'book_id' => Book::factory()->create()->id,
        'status' => 'returned',
        'returned_at' => now(),
    ], $attrs));
    if (isset($attrs['created_at'])) {
        $borrow->forceFill(['created_at' => $attrs['created_at']])->save();
    }

    return $borrow;
}

it('summarises circulation for the chosen period in library time', function () {
    $popular = Book::factory()->create(['title' => 'Paling Laris']);
    // 2026-11-30 18:00 UTC = 1 Des 01:00 WIB: masuk periode Desember.
    reportLoan(['book_id' => $popular->id, 'created_at' => Carbon::parse('2026-11-30 18:00', 'UTC'), 'closed_at' => Carbon::parse('2026-12-05', 'UTC'), 'fine_amount' => 3000, 'fine_settlement' => 'paid', 'fine_settled_at' => Carbon::parse('2026-12-06', 'UTC')]);
    reportLoan(['book_id' => $popular->id, 'status' => 'borrowed', 'created_at' => Carbon::parse('2026-12-10', 'UTC')]);
    reportLoan(['status' => 'rejected', 'created_at' => Carbon::parse('2026-12-11', 'UTC')]);
    // 2026-11-30 16:00 UTC = 23:00 WIB 30 Nov: di luar periode.
    reportLoan(['created_at' => Carbon::parse('2026-11-30 16:00', 'UTC')]);

    $admin = User::factory()->create(['role' => 'admin']);
    $response = $this->actingAs($admin)->get(route('admin.reports', ['from' => '2026-12-01', 'to' => '2026-12-31']))->assertOk();

    expect($response->viewData('summary'))->toMatchArray([
        'requests' => 3,
        'loans' => 2,
        'returned' => 1,
        'late' => 1,
        'fines_recorded' => 3000,
        'fines_paid' => 3000,
    ]);
    $response->assertSeeInOrder(['Buku terpopuler', 'Paling Laris', '2×']);
});

it('exports borrows as CSV and neutralises spreadsheet formulas', function () {
    $book = Book::factory()->create(['title' => '=HYPERLINK("http://evil")']);
    reportLoan(['book_id' => $book->id, 'created_at' => Carbon::parse('2026-12-10', 'UTC'), 'fine_amount' => 2000]);

    $admin = User::factory()->create(['role' => 'admin']);
    $response = $this->actingAs($admin)->get(route('admin.reports.export', ['from' => '2026-12-01', 'to' => '2026-12-31']));
    $response->assertOk()->assertHeader('content-disposition', 'attachment; filename=peminjaman-20261201-20261231.csv');

    $csv = $response->streamedContent();
    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->toContain('Referensi pembayaran')
        ->toContain("'=HYPERLINK")
        ->toContain('unpaid')
        ->not->toContain(',=HYPERLINK');
});

it('keeps reports for admins only and validates the range', function () {
    $member = User::factory()->create();
    $this->actingAs($member)->get(route('admin.reports'))->assertForbidden();
    $this->actingAs($member)->get(route('admin.reports.export'))->assertForbidden();

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.reports', ['from' => '2026-12-31', 'to' => '2026-12-01']))->assertSessionHasErrors('to');
    $this->actingAs($admin)->get(route('admin.reports'))->assertOk()->assertSee('Peminjaman per bulan');
});
