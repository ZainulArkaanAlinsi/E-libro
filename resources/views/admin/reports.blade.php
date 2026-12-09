@extends('layouts.admin')
@section('title', 'Laporan')
@section('heading', 'Laporan')

@section('content')
    @php
        $tz = config('library.timezone');
        $presets = [
            'Bulan ini' => [now($tz)->startOfMonth(), now($tz)],
            '30 hari' => [now($tz)->subDays(29), now($tz)],
            'Tahun ini' => [now($tz)->startOfYear(), now($tz)],
        ];
        $query = ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')];
    @endphp

    <form method="GET" class="flex flex-wrap items-end gap-3">
        <div>
            <label for="from" class="text-sm font-medium">Dari</label>
            <input id="from" type="date" name="from" value="{{ $query['from'] }}" class="input mt-1 h-10 min-h-0">
        </div>
        <div>
            <label for="to" class="text-sm font-medium">Sampai</label>
            <input id="to" type="date" name="to" value="{{ $query['to'] }}" class="input mt-1 h-10 min-h-0">
        </div>
        <button class="btn-primary h-10 min-h-0">Tampilkan</button>
        <a href="{{ route('admin.reports.export', $query) }}" class="btn-secondary h-10 min-h-0">Ekspor CSV</a>
    </form>
    <div class="mt-3 flex flex-wrap gap-2 text-sm">
        @foreach ($presets as $label => [$a, $b])
            @php($p = ['from' => $a->format('Y-m-d'), 'to' => $b->format('Y-m-d')])
            <a href="{{ route('admin.reports', $p) }}" @class(['chip border', 'border-forest bg-forest-50 font-medium' => $p === $query, 'border-line text-ink-2 hover:text-ink' => $p !== $query])>{{ $label }}</a>
        @endforeach
    </div>
    @if ($errors->any())
        <p class="mt-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <p class="mt-6 text-sm text-ink-2">Periode {{ $from->translatedFormat('d M Y') }} – {{ $to->translatedFormat('d M Y') }} (WIB).</p>

    <div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['Peminjaman disetujui', number_format($summary['loans'], 0, ',', '.'), 'dari '.$summary['requests'].' permintaan'],
            ['Dikembalikan', number_format($summary['returned'], 0, ',', '.'), $summary['late'].' terlambat · '.$summary['lost'].' hilang'],
            ['Anggota aktif', number_format($summary['active_members'], 0, ',', '.'), $summary['members'].' anggota baru'],
            ['Ulasan baru', number_format($summary['reviews'], 0, ',', '.'), null],
        ] as [$label, $value, $note])
            <div class="rounded-xl border border-line bg-surface p-4">
                <p class="text-sm text-ink-2">{{ $label }}</p>
                <p class="mt-1 font-serif text-3xl font-semibold tabular-nums">{{ $value }}</p>
                @if ($note)<p class="mt-1 text-xs text-ink-2">{{ $note }}</p>@endif
            </div>
        @endforeach
    </div>

    <div class="mt-3 grid gap-3 sm:grid-cols-3">
        @foreach ([['Denda dicatat', $summary['fines_recorded']], ['Denda dibayar', $summary['fines_paid']], ['Denda dihapuskan', $summary['fines_waived']]] as [$label, $amount])
            <div class="rounded-xl border border-line bg-surface p-4">
                <p class="text-sm text-ink-2">{{ $label }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums"><x-rupiah :amount="$amount" /></p>
            </div>
        @endforeach
    </div>

    <section class="mt-10" aria-labelledby="monthly-title">
        <h2 id="monthly-title" class="font-serif text-xl font-semibold">Peminjaman per bulan</h2>
        <p class="text-sm text-ink-2">12 bulan terakhir, peminjaman yang disetujui.</p>
        @php($max = max(1, collect($monthly)->max('total')))
        <table class="mt-4 w-full text-sm">
            <caption class="sr-only">Jumlah peminjaman disetujui per bulan</caption>
            <thead class="sr-only"><tr><th scope="col">Bulan</th><th scope="col">Peminjaman</th></tr></thead>
            <tbody>
                @foreach ($monthly as $row)
                    <tr>
                        <th scope="row" class="w-16 py-1 pr-3 text-left font-normal text-ink-2">{{ $row['label'] }}</th>
                        <td class="py-1">
                            <div class="flex items-center gap-2">
                                <div class="h-4 rounded-sm bg-forest" style="width: {{ $row['total'] ? max(2, round($row['total'] / $max * 100)) : 0 }}%"></div>
                                <span class="tabular-nums text-ink-2">{{ $row['total'] }}</span>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <div class="mt-10 grid gap-8 lg:grid-cols-2">
        <section aria-labelledby="top-books">
            <h2 id="top-books" class="font-serif text-xl font-semibold">Buku terpopuler</h2>
            @if ($topBooks->isEmpty())
                <p class="mt-3 text-sm text-ink-2">Belum ada peminjaman di periode ini.</p>
            @else
                <ol class="mt-3 divide-y divide-line overflow-hidden rounded-xl border border-line bg-surface text-sm">
                    @foreach ($topBooks as $i => $row)
                        <li class="flex items-center gap-3 p-3">
                            <span class="w-5 text-right tabular-nums text-ink-3">{{ $loop->iteration }}</span>
                            <a href="{{ route('book.show', $row['book']->slug) }}" class="min-w-0 flex-1 truncate font-medium hover:underline">{{ $row['book']->title }}</a>
                            <span class="tabular-nums text-ink-2">{{ $row['total'] }}×</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
        <section aria-labelledby="top-members">
            <h2 id="top-members" class="font-serif text-xl font-semibold">Anggota paling aktif</h2>
            @if ($topMembers->isEmpty())
                <p class="mt-3 text-sm text-ink-2">Belum ada peminjaman di periode ini.</p>
            @else
                <ol class="mt-3 divide-y divide-line overflow-hidden rounded-xl border border-line bg-surface text-sm">
                    @foreach ($topMembers as $row)
                        <li class="flex items-center gap-3 p-3">
                            <span class="w-5 text-right tabular-nums text-ink-3">{{ $loop->iteration }}</span>
                            <span class="min-w-0 flex-1 truncate"><span class="font-medium">{{ $row['user']->name }}</span> <span class="text-ink-2">· {{ $row['user']->email }}</span></span>
                            <span class="tabular-nums text-ink-2">{{ $row['total'] }}×</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
@endsection
