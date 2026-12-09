<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrow;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const APPROVED = [Borrow::STATUS_BORROWED, Borrow::STATUS_RETURNED, Borrow::STATUS_LOST];

    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        $created = fn () => Borrow::whereBetween('created_at', [$from, $to]);
        $closed = fn () => Borrow::whereBetween('closed_at', [$from, $to]);

        $summary = [
            'requests' => $created()->count(),
            'loans' => $created()->whereIn('status', self::APPROVED)->count(),
            'returned' => $closed()->where('status', Borrow::STATUS_RETURNED)->count(),
            'late' => $closed()->where('status', Borrow::STATUS_RETURNED)->where('fine_amount', '>', 0)->count(),
            'lost' => $closed()->where('status', Borrow::STATUS_LOST)->count(),
            'members' => User::where('role', 'user')->whereBetween('created_at', [$from, $to])->count(),
            'active_members' => $created()->distinct()->count('user_id'),
            'reviews' => Review::whereBetween('created_at', [$from, $to])->count(),
            'fines_recorded' => (int) $closed()->sum('fine_amount'),
            'fines_paid' => (int) Borrow::where('fine_settlement', 'paid')->whereBetween('fine_settled_at', [$from, $to])->sum('fine_amount'),
            'fines_waived' => (int) Borrow::where('fine_settlement', 'waived')->whereBetween('fine_settled_at', [$from, $to])->sum('fine_amount'),
        ];

        $topBooks = Borrow::selectRaw('book_id, COUNT(*) as total')
            ->whereBetween('created_at', [$from, $to])
            ->whereIn('status', self::APPROVED)
            ->groupBy('book_id')
            ->orderByDesc('total')
            ->limit(10)
            ->get();
        $books = Book::whereKey($topBooks->pluck('book_id'))->get(['id', 'title', 'slug', 'author'])->keyBy('id');
        $topBooks = $topBooks->map(fn ($row) => ['book' => $books[$row->book_id] ?? null, 'total' => (int) $row->total])
            ->filter(fn ($row) => $row['book']);

        $topMembers = Borrow::selectRaw('user_id, COUNT(*) as total')
            ->whereBetween('created_at', [$from, $to])
            ->whereIn('status', self::APPROVED)
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->limit(10)
            ->get();
        $users = User::whereKey($topMembers->pluck('user_id'))->get(['id', 'name', 'email'])->keyBy('id');
        $topMembers = $topMembers->map(fn ($row) => ['user' => $users[$row->user_id] ?? null, 'total' => (int) $row->total])
            ->filter(fn ($row) => $row['user']);

        $monthly = $this->monthlyLoans();

        return view('admin.reports', [
            'summary' => $summary,
            'topBooks' => $topBooks,
            'topMembers' => $topMembers,
            'monthly' => $monthly,
            'from' => $from->copy()->setTimezone($this->tz()),
            'to' => $to->copy()->setTimezone($this->tz()),
        ]);
    }

    // Ekspor transaksi peminjaman yang diajukan dalam rentang tanggal, untuk dibuka di Excel/Sheets.
    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $tz = $this->tz();
        $date = fn (?Carbon $d, string $format = 'Y-m-d H:i') => $d ? $d->copy()->setTimezone($tz)->format($format) : '';

        $filename = 'peminjaman-'.$from->copy()->setTimezone($tz)->format('Ymd').'-'.$to->copy()->setTimezone($tz)->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($from, $to, $date) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8.
            fputcsv($out, ['ID', 'Diajukan', 'Anggota', 'Email', 'Buku', 'ISBN', 'Status', 'Tenggat', 'Ditutup', 'Perpanjangan', 'Denda (Rp)', 'Status denda', 'Referensi pembayaran']);

            Borrow::with(['user:id,name,email', 'book:id,title,isbn', 'finePayment:id,reference'])
                ->whereBetween('created_at', [$from, $to])
                ->orderBy('id')
                ->chunk(500, function ($borrows) use ($out, $date) {
                    foreach ($borrows as $b) {
                        fputcsv($out, array_map([$this, 'cell'], [
                            $b->id,
                            $date($b->created_at),
                            $b->user?->name,
                            $b->user?->email,
                            $b->book?->title,
                            $b->book?->isbn,
                            $b->status,
                            $date($b->returned_at, 'Y-m-d'),
                            $date($b->closed_at),
                            $b->renewal_count,
                            $b->fine_amount,
                            $b->fine_amount > 0 ? ($b->fine_settlement ?? 'unpaid') : '',
                            $b->finePayment?->reference,
                        ]));
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Cegah CSV/formula injection: sel teks yang diawali karakter rumus dibuat literal.
     */
    public function cell(mixed $value): string|int
    {
        if (is_int($value)) {
            return $value;
        }
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    /** @return array{0: Carbon, 1: Carbon} awal dan akhir rentang (UTC), dari tanggal di zona perpustakaan. */
    private function range(Request $request): array
    {
        $data = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
        ]);
        $tz = $this->tz();
        $from = isset($data['from']) ? Carbon::createFromFormat('Y-m-d', $data['from'], $tz)->startOfDay() : now($tz)->startOfMonth();
        $to = isset($data['to']) ? Carbon::createFromFormat('Y-m-d', $data['to'], $tz)->endOfDay() : now($tz)->endOfDay();

        return [$from->setTimezone(config('app.timezone')), $to->setTimezone(config('app.timezone'))];
    }

    /** Jumlah peminjaman disetujui per bulan, 12 bulan terakhir (zona perpustakaan). */
    private function monthlyLoans(): array
    {
        $tz = $this->tz();
        $start = now($tz)->startOfMonth()->subMonths(11);

        $months = [];
        for ($m = $start->copy(); $m <= now($tz); $m->addMonth()) {
            $months[$m->format('Y-m')] = ['label' => $m->translatedFormat('M y'), 'total' => 0];
        }

        Borrow::whereIn('status', self::APPROVED)
            ->where('created_at', '>=', $start->copy()->setTimezone(config('app.timezone')))
            ->pluck('created_at')
            ->each(function (Carbon $at) use (&$months, $tz) {
                $key = $at->copy()->setTimezone($tz)->format('Y-m');
                if (isset($months[$key])) {
                    $months[$key]['total']++;
                }
            });

        return array_values($months);
    }

    private function tz(): string
    {
        return config('library.timezone');
    }
}
