@extends('layouts.admin')
@section('title', 'Reservasi')
@section('heading', 'Reservasi')

@section('content')
    <nav class="flex gap-1 overflow-x-auto scrollbar-none border-b border-line text-sm" aria-label="Filter status">
        @foreach ([null => 'Aktif', 'ready' => 'Siap diambil', 'waiting' => 'Menunggu', 'fulfilled' => 'Dipinjam', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan'] as $key => $label)
            <a href="{{ route('admin.reservations', array_filter(['status' => $key])) }}" @class(['-mb-px whitespace-nowrap border-b-2 px-3 py-3', 'border-forest font-medium' => (string) $status === (string) $key, 'border-transparent text-ink-2 hover:text-ink' => (string) $status !== (string) $key])>{{ $label }}</a>
        @endforeach
    </nav>
    <p class="mt-4 text-sm text-ink-2">Saat buku kembali, pemesan terdepan otomatis mendapat buku dan punya waktu {{ config('library.hold_days') }} hari untuk mengajukan pinjam. Lewat dari itu buku diteruskan ke antrean berikutnya.</p>

    @if ($reservations->isEmpty())
        <x-empty-state class="mt-6" title="Tidak ada reservasi" icon="clock" />
    @else
        <div class="card mt-6 overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="border-b border-line bg-surface-2 text-xs uppercase tracking-wider text-ink-2">
                    <tr><th class="px-4 py-3 font-medium">Buku</th><th class="px-4 py-3 font-medium">Anggota</th><th class="px-4 py-3 font-medium">Keterangan</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3 text-right font-medium">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($reservations as $reservation)
                        @php
                            [$badge, $badgeClass] = match ($reservation->status) {
                                'ready' => ['Siap diambil', 'bg-forest-50 text-forest'],
                                'waiting' => ['Menunggu', 'bg-amber-50 text-amber-800'],
                                'fulfilled' => ['Dipinjam', 'bg-surface-2 text-ink-2'],
                                'expired' => ['Kedaluwarsa', 'bg-red-50 text-red-800'],
                                default => ['Dibatalkan', 'bg-surface-2 text-ink-2'],
                            };
                        @endphp
                        <tr>
                            <td class="px-4 py-3"><a href="{{ route('book.show', $reservation->book->slug) }}" class="font-medium hover:underline line-clamp-1">{{ $reservation->book->title }}</a></td>
                            <td class="px-4 py-3"><span class="block">{{ $reservation->user->name }}</span><span class="text-xs text-ink-2">{{ $reservation->user->email }}</span></td>
                            <td class="px-4 py-3 text-ink-2">
                                @if ($reservation->status === 'ready')
                                    Disimpan sampai {{ $reservation->expires_at?->libraryTime()->translatedFormat('d M Y, H:i T') }}
                                @elseif ($reservation->status === 'waiting')
                                    Antrean ke-{{ $reservation->queuePosition() }} · sejak {{ $reservation->created_at->libraryTime()->translatedFormat('d M Y') }}
                                @else
                                    Diperbarui {{ $reservation->updated_at->libraryTime()->translatedFormat('d M Y') }}
                                @endif
                            </td>
                            <td class="px-4 py-3"><span class="chip {{ $badgeClass }}">{{ $badge }}</span></td>
                            <td class="px-4 py-3 text-right">
                                @if ($reservation->isActive())
                                    <form action="{{ route('reservation.destroy', $reservation) }}" method="POST" class="inline">@csrf @method('DELETE')
                                        <button class="btn-secondary h-9 min-h-0 px-3 text-xs" data-confirm="Batalkan reservasi ini?">Batalkan</button>
                                    </form>
                                @else
                                    <span class="text-xs text-ink-3">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $reservations->links() }}</div>
    @endif
@endsection
