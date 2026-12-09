@extends('layouts.admin')
@section('title', 'Peminjaman')
@section('heading', 'Peminjaman')

@section('content')
    <nav class="flex gap-1 overflow-x-auto scrollbar-none border-b border-line text-sm" aria-label="Filter status">
        @foreach ([null => 'Aktif', 'pending' => 'Menunggu', 'borrowed' => 'Dipinjam', 'returned' => 'Dikembalikan', 'lost' => 'Hilang', 'rejected' => 'Ditolak'] as $key => $label)
            <a href="{{ route('dashboard.borrow-list', array_filter(['status' => $key])) }}" @class(['-mb-px whitespace-nowrap border-b-2 px-3 py-3', 'border-forest font-medium' => (string) $status === (string) $key, 'border-transparent text-ink-2 hover:text-ink' => (string) $status !== (string) $key])>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($borrows->isEmpty())
        <x-empty-state class="mt-6" title="Tidak ada data peminjaman" icon="clipboard" />
    @else
        <div class="card mt-6 overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="border-b border-line bg-surface-2 text-xs uppercase tracking-wider text-ink-2">
                    <tr><th class="px-4 py-3 font-medium">Buku</th><th class="px-4 py-3 font-medium">Anggota</th><th class="px-4 py-3 font-medium">Tenggat</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3 text-right font-medium">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($borrows as $borrow)
                        @php $late = $borrow->isOverdue(); @endphp
                        <tr>
                            <td class="px-4 py-3"><a href="{{ route('book.show', $borrow->book->slug) }}" class="font-medium hover:underline line-clamp-1">{{ $borrow->book->title }}</a>@if ($borrow->copy)<span class="font-mono text-xs text-ink-2">{{ $borrow->copy->code }}</span>@endif</td>
                            <td class="px-4 py-3"><span class="block">{{ $borrow->user->name }}</span><span class="text-xs text-ink-2">{{ $borrow->user->email }}</span></td>
                            <td @class(['px-4 py-3 tabular-nums', 'font-medium text-red-700' => $late])>{{ $borrow->returned_at?->libraryTime()->translatedFormat('d M Y') ?? '—' }}{{ $late ? ' · terlambat' : '' }}
                                @if ($late && $borrow->accruingFine() > 0)<span class="block text-xs">denda berjalan <x-rupiah :amount="$borrow->accruingFine()" /></span>@endif
                                @if ($borrow->fine_amount > 0)<span @class(['block text-xs', 'text-red-700' => $borrow->hasUnsettledFine(), 'text-ink-2' => ! $borrow->hasUnsettledFine()])>denda <x-rupiah :amount="$borrow->fine_amount" />{{ $borrow->hasUnsettledFine() ? ' · belum lunas' : '' }}</span>@endif
                            </td>
                            <td class="px-4 py-3"><x-borrow-status :status="$borrow->status" /></td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    @php
                                        $actions = match ($borrow->status) {
                                            'pending' => [['borrow.decline', 'Tolak', 'btn-secondary', null], ['borrow.accept', 'Setujui', 'btn-primary', null]],
                                            'borrowed' => [['borrow.lost', 'Hilang', 'btn-secondary', 'Tandai buku ini hilang? Anggota dikenai biaya ganti '.\App\Support\Money::rupiah(config('library.lost_book_fee')).' ditambah denda terlambat.'], ['borrow.return', 'Dikembalikan', 'btn-primary', null]],
                                            default => [],
                                        };
                                    @endphp
                                    @forelse ($actions as [$routeName, $label, $style, $confirm])
                                        <form action="{{ route($routeName) }}" method="POST">@csrf @method('PATCH')
                                            <input type="hidden" name="id" value="{{ $borrow->id }}">
                                            <button class="{{ $style }} h-9 min-h-0 px-3 text-xs" @if($confirm) data-confirm="{{ $confirm }}" @endif>{{ $label }}</button>
                                        </form>
                                    @empty
                                        <span class="text-xs text-ink-3">—</span>
                                    @endforelse
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $borrows->links() }}</div>
    @endif
@endsection
