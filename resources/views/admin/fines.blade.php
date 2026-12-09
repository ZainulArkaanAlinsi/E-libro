@extends('layouts.admin')
@section('title', 'Denda')
@section('heading', 'Denda')

@section('content')
    <div class="grid gap-3 sm:grid-cols-3">
        <div class="card p-4">
            <p class="text-sm text-ink-2">Belum lunas</p>
            <p @class(['mt-2 font-serif text-2xl font-semibold', 'text-red-700' => $outstanding > 0])><x-rupiah :amount="$outstanding" /></p>
        </div>
        <div class="card p-4">
            <p class="text-sm text-ink-2">Denda berjalan (belum kembali)</p>
            <p class="mt-2 font-serif text-2xl font-semibold"><x-rupiah :amount="$accruing" /></p>
        </div>
        <div class="card p-4 text-sm text-ink-2">
            <p>Tarif: <x-rupiah :amount="config('library.fine_per_day')" class="text-ink" /> per hari terlambat · ganti buku hilang <x-rupiah :amount="config('library.lost_book_fee')" class="text-ink" />.</p>
            <p class="mt-1">Anggota dengan denda belum lunas tidak bisa meminjam atau memesan.</p>
        </div>
    </div>

    <nav class="mt-8 flex gap-1 overflow-x-auto scrollbar-none border-b border-line text-sm" aria-label="Filter denda">
        @foreach ([null => 'Belum lunas', 'settled' => 'Selesai'] as $key => $label)
            @php $current = $settled ? 'settled' : ''; @endphp
            <a href="{{ route('admin.fines', array_filter(['status' => $key])) }}" @class(['-mb-px whitespace-nowrap border-b-2 px-3 py-3', 'border-forest font-medium' => $current === (string) $key, 'border-transparent text-ink-2 hover:text-ink' => $current !== (string) $key])>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($fines->isEmpty())
        <x-empty-state class="mt-6" :title="$settled ? 'Belum ada denda yang diselesaikan' : 'Tidak ada denda yang belum lunas'" icon="check" />
    @else
        <div class="card mt-6 overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="border-b border-line bg-surface-2 text-xs uppercase tracking-wider text-ink-2">
                    <tr><th class="px-4 py-3 font-medium">Anggota</th><th class="px-4 py-3 font-medium">Buku</th><th class="px-4 py-3 font-medium">Alasan</th><th class="px-4 py-3 text-right font-medium">Nominal</th><th class="px-4 py-3 text-right font-medium">{{ $settled ? 'Penyelesaian' : 'Aksi' }}</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($fines as $borrow)
                        <tr>
                            <td class="px-4 py-3"><span class="block">{{ $borrow->user->name }}</span><span class="text-xs text-ink-2">{{ $borrow->user->email }}</span></td>
                            <td class="px-4 py-3"><a href="{{ route('book.show', $borrow->book->slug) }}" class="font-medium hover:underline line-clamp-1">{{ $borrow->book->title }}</a></td>
                            <td class="px-4 py-3 text-ink-2">
                                {{ $borrow->status === 'lost' ? 'Buku hilang' : 'Terlambat' }}{{ $borrow->overdueDays() ? ' · '.$borrow->overdueDays().' hari' : '' }}
                                <span class="block text-xs">Tenggat {{ $borrow->returned_at?->libraryTime()->translatedFormat('d M Y') }} · ditutup {{ $borrow->closed_at?->libraryTime()->translatedFormat('d M Y') ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-3 text-right font-medium"><x-rupiah :amount="$borrow->fine_amount" /></td>
                            <td class="px-4 py-3">
                                @if ($settled)
                                    <span class="block text-right text-ink-2">{{ $borrow->fine_settlement === 'paid' ? ($borrow->finePayment ? 'Lunas online · '.$borrow->finePayment->reference : 'Lunas') : 'Dihapuskan' }} · {{ $borrow->fine_settled_at?->libraryTime()->translatedFormat('d M Y') }}</span>
                                @else
                                    <div class="flex justify-end gap-2">
                                        <form action="{{ route('admin.fines.settle', $borrow) }}" method="POST">@csrf @method('PATCH')
                                            <input type="hidden" name="settlement" value="waived">
                                            <button class="btn-secondary h-9 min-h-0 px-3 text-xs" data-confirm="Hapuskan denda ini tanpa pembayaran?">Hapuskan</button>
                                        </form>
                                        <form action="{{ route('admin.fines.settle', $borrow) }}" method="POST">@csrf @method('PATCH')
                                            <input type="hidden" name="settlement" value="paid">
                                            <button class="btn-primary h-9 min-h-0 px-3 text-xs" data-confirm="Catat denda ini sudah dibayar?">Tandai lunas</button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $fines->links() }}</div>
    @endif
@endsection
