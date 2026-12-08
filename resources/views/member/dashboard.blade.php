@extends('layouts.site')
@section('title', 'Perpustakaanku')
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="container-page py-10">
        <p class="eyebrow">Perpustakaanku</p>
        <h1 class="mt-1 font-serif text-3xl font-semibold tracking-tight">Halo, {{ \Illuminate\Support\Str::words(auth()->user()->name, 2, '') }}</h1>
        @include('member._nav')

        @php
            $borrowed = $active->where('status', 'borrowed');
            $overdue = $borrowed->filter(fn ($b) => $b->isOverdue());
        @endphp
        @foreach ($holds as $hold)
            <div class="mt-6 flex flex-wrap items-center gap-3 rounded-xl border border-forest/30 bg-forest-50 p-4 text-sm" role="status">
                <x-icon name="check" class="h-5 w-5 shrink-0 text-forest" />
                <p class="flex-1">Reservasi <strong>{{ $hold->book->title }}</strong> siap diambil. Ajukan pinjam sebelum {{ $hold->expires_at->libraryTime()->translatedFormat('d M Y, H:i T') }}.</p>
                <form action="{{ route('borrow.request', $hold->book_id) }}" method="POST">@csrf
                    <button class="btn-primary h-9 min-h-0 px-3 text-xs">Ajukan pinjam</button>
                </form>
            </div>
        @endforeach
        @if ($fineTotal > 0)
            <a href="{{ route('member.borrows') }}" class="mt-6 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">
                <x-icon name="alert" class="h-5 w-5 shrink-0" />
                <span class="flex-1">Denda belum lunas <strong><x-rupiah :amount="$fineTotal" /></strong>. Peminjaman dan reservasi baru ditahan sampai lunas.</span>
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        @endif

        <div class="mt-8 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ([
                ['Sedang dipinjam', $borrowed->count(), 'book'],
                ['Menunggu persetujuan', $active->where('status', 'pending')->count(), 'clock'],
                ['Terlambat', $overdue->count(), 'alert'],
                ['Favorit', $favoritesCount, 'heart'],
            ] as [$label, $value, $icon])
                <div class="card p-4">
                    <div class="flex items-center justify-between text-ink-2"><span class="text-sm">{{ $label }}</span><x-icon :name="$icon" class="h-4 w-4" /></div>
                    <p @class(['mt-2 font-serif text-3xl font-semibold', 'text-red-700' => $label === 'Terlambat' && $value > 0])>{{ $value }}</p>
                </div>
            @endforeach
        </div>

        <section class="mt-12">
            <x-section-header title="Pinjaman aktif" :href="route('member.borrows')" />
            @if ($active->isEmpty())
                <x-empty-state title="Belum ada pinjaman aktif">Cari buku di <a href="{{ route('catalog') }}" class="text-forest underline">katalog</a> lalu ajukan pinjaman.</x-empty-state>
            @else
                <ul class="divide-y divide-line overflow-hidden rounded-xl border border-line bg-surface">
                    @foreach ($active as $borrow)
                        <li class="flex items-center gap-4 p-4">
                            <x-cover :book="$borrow->book" class="w-12 shrink-0" sizes="48px" />
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('book.show', $borrow->book->slug) }}" class="font-serif font-semibold hover:underline line-clamp-1">{{ $borrow->book->title }}</a>
                                <p class="text-sm text-ink-2">
                                    @if ($borrow->status === 'borrowed')
                                        @if ($borrow->isOverdue())
                                            <span class="font-medium text-red-700">Terlambat sejak {{ $borrow->returned_at->libraryTime()->translatedFormat('d M Y') }}</span>
                                        @else
                                            Kembalikan sebelum {{ $borrow->returned_at?->libraryTime()->translatedFormat('d M Y') }} ({{ $borrow->returned_at?->diffForHumans() }})
                                        @endif
                                    @else
                                        Diajukan {{ $borrow->created_at->diffForHumans() }}
                                    @endif
                                </p>
                            </div>
                            <x-borrow-status :status="$borrow->status" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($reading->isNotEmpty())
            <section class="mt-12">
                <x-section-header title="Lanjutkan membaca" />
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach ($reading as $session)
                        <a href="{{ route('read', $session->book->slug) }}" class="card flex items-center gap-3 p-3 hover:border-forest/30">
                            <x-cover :book="$session->book" class="w-12 shrink-0" sizes="48px" />
                            <span class="min-w-0">
                                <span class="block font-serif text-sm font-semibold line-clamp-2">{{ $session->book->title }}</span>
                                <span class="text-xs text-ink-2">Dibuka {{ $session->last_opened_at->diffForHumans() }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($suggestions->isNotEmpty())
            <section class="mt-12">
                <x-section-header eyebrow="Gratis" title="Bisa langsung dibaca" :href="route('catalog', ['online' => 1])" />
                <div class="grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach ($suggestions as $book)<x-book-card :book="$book" />@endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
