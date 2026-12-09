@extends('layouts.site')
@section('title', 'Pinjaman saya')
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="container-page py-10">
        <p class="eyebrow">Perpustakaanku</p>
        <h1 class="mt-1 font-serif text-3xl font-semibold tracking-tight">Pinjaman saya</h1>
        @include('member._nav')

        @if ($fineTotal > 0)
            <div id="bayar-denda" class="mt-8 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="status">
                <div class="flex items-start gap-3">
                    <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
                    <p class="flex-1">Denda belum lunas <strong><x-rupiah :amount="$fineTotal" /></strong>. Selama belum lunas kamu belum bisa meminjam atau memesan buku. Bayar online di bawah atau di meja sirkulasi.</p>
                </div>
                <form action="{{ route('fine-payment.store') }}" method="POST" class="mt-4 flex flex-wrap items-center gap-3 pl-8">@csrf
                    <fieldset class="flex flex-wrap gap-3">
                        <legend class="sr-only">Metode pembayaran</legend>
                        @foreach (\App\Models\FinePayment::METHODS as $value => $label)
                            <label class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-white px-3 py-2 text-ink">
                                <input type="radio" name="method" value="{{ $value }}" @checked($loop->first) class="accent-forest"> {{ $label }}
                            </label>
                        @endforeach
                    </fieldset>
                    <button class="btn-primary h-10 min-h-0 px-4 text-sm">Bayar denda</button>
                </form>
            </div>
        @endif

        <section class="mt-10" aria-labelledby="sec-reservations">
            <h2 id="sec-reservations" class="font-serif text-xl font-semibold">Reservasi <span class="text-base font-normal text-ink-2">({{ $reservations->count() }})</span></h2>
            @if ($reservations->isEmpty())
                <p class="mt-3 text-sm text-ink-2">Tidak ada. Buku yang sedang dipinjam orang lain bisa kamu pesan dari halaman bukunya.</p>
            @else
                <ul class="mt-4 divide-y divide-line overflow-hidden rounded-xl border border-line bg-surface">
                    @foreach ($reservations as $reservation)
                        <li class="flex flex-wrap items-center gap-4 p-4">
                            <x-cover :book="$reservation->book" class="w-12 shrink-0" sizes="48px" />
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('book.show', $reservation->book->slug) }}" class="font-serif font-semibold hover:underline line-clamp-1">{{ $reservation->book->title }}</a>
                                <p class="text-sm text-ink-2">
                                    @if ($reservation->isHeld())
                                        <span class="font-medium text-forest">Siap diambil · ajukan pinjam sebelum {{ $reservation->expires_at->libraryTime()->translatedFormat('d M Y, H:i T') }}</span>
                                    @else
                                        Antrean ke-{{ $reservation->queuePosition() }} · dipesan {{ $reservation->created_at->libraryTime()->translatedFormat('d M Y') }}
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                @if ($reservation->isHeld())
                                    <form action="{{ route('borrow.request', $reservation->book_id) }}" method="POST">@csrf
                                        <button class="btn-primary h-9 min-h-0 px-3 text-xs">Ajukan pinjam</button>
                                    </form>
                                @endif
                                <form action="{{ route('reservation.destroy', $reservation) }}" method="POST">@csrf @method('DELETE')
                                    <button class="btn-secondary h-9 min-h-0 px-3 text-xs" data-confirm="Batalkan reservasi buku ini?">Batalkan</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($payments->isNotEmpty())
            <section class="mt-10" aria-labelledby="sec-payments">
                <h2 id="sec-payments" class="font-serif text-xl font-semibold">Pembayaran denda</h2>
                <ul class="mt-4 divide-y divide-line overflow-hidden rounded-xl border border-line bg-surface text-sm">
                    @foreach ($payments as $payment)
                        <li class="flex flex-wrap items-center gap-3 p-4">
                            <a href="{{ route('fine-payment.show', $payment) }}" class="font-mono font-medium hover:underline">{{ $payment->reference }}</a>
                            <span class="text-ink-2">{{ $payment->methodLabel() }} · {{ $payment->created_at->libraryTime()->translatedFormat('d M Y') }}</span>
                            <span class="ml-auto font-medium"><x-rupiah :amount="$payment->amount" /></span>
                            @if ($payment->isPending())
                                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800">Menunggu pembayaran</span>
                            @else
                                <span class="rounded-full bg-forest-50 px-2 py-0.5 text-xs font-medium text-forest">Lunas</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @foreach (['active' => 'Sedang dipinjam', 'pending' => 'Menunggu persetujuan', 'history' => 'Riwayat'] as $key => $title)
            <section class="mt-10" aria-labelledby="sec-{{ $key }}">
                <h2 id="sec-{{ $key }}" class="font-serif text-xl font-semibold">{{ $title }} <span class="text-base font-normal text-ink-2">({{ $groups[$key]->count() }})</span></h2>
                @if ($groups[$key]->isEmpty())
                    <p class="mt-3 text-sm text-ink-2">Tidak ada.</p>
                @else
                    <ul class="mt-4 divide-y divide-line overflow-hidden rounded-xl border border-line bg-surface">
                        @foreach ($groups[$key] as $borrow)
                            <li class="flex flex-wrap items-center gap-4 p-4">
                                <x-cover :book="$borrow->book" class="w-12 shrink-0" sizes="48px" />
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('book.show', $borrow->book->slug) }}" class="font-serif font-semibold hover:underline line-clamp-1">{{ $borrow->book->title }}</a>
                                    <p class="text-sm text-ink-2">
                                        @switch($borrow->status)
                                            @case('borrowed')
                                                @if ($borrow->isOverdue())
                                                    <span class="font-medium text-red-700">Terlambat · tenggat {{ $borrow->returned_at->libraryTime()->translatedFormat('d M Y') }}@if ($borrow->accruingFine() > 0) · denda berjalan <x-rupiah :amount="$borrow->accruingFine()" />@endif</span>
                                                @else
                                                    Tenggat {{ $borrow->returned_at?->libraryTime()->translatedFormat('d M Y') }}
                                                @endif
                                                @break
                                            @case('pending') Diajukan {{ $borrow->created_at->libraryTime()->translatedFormat('d M Y') }} @break
                                            @case('returned') Dikembalikan {{ ($borrow->closed_at ?? $borrow->updated_at)->libraryTime()->translatedFormat('d M Y') }} @break
                                            @default Diperbarui {{ $borrow->updated_at->libraryTime()->translatedFormat('d M Y') }}
                                        @endswitch
                                        @if ($borrow->fine_amount > 0)
                                            · Denda <x-rupiah :amount="$borrow->fine_amount" />
                                            @if ($borrow->fine_settlement === 'paid') <span class="text-forest">(lunas)</span>
                                            @elseif ($borrow->fine_settlement === 'waived') <span>(dihapuskan)</span>
                                            @else <span class="font-medium text-red-700">(belum lunas)</span>
                                            @endif
                                        @endif
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if ($borrow->status === 'borrowed')
                                        @if ($borrow->renewalBlockReason() === null && ! $fineTotal)
                                            <form action="{{ route('borrow.renew', $borrow) }}" method="POST">@csrf
                                                <button class="btn-secondary h-9 min-h-0 px-3 text-xs" data-confirm="Perpanjang pinjaman {{ config('library.loan_days') }} hari lagi?">
                                                    <x-icon name="refresh" class="h-3.5 w-3.5" /> Perpanjang
                                                </button>
                                            </form>
                                        @elseif ($borrow->renewal_count > 0)
                                            <span class="text-xs text-ink-2">Sudah diperpanjang</span>
                                        @endif
                                    @endif
                                    <x-borrow-status :status="$borrow->status" />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </div>
@endsection
