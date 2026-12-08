@extends('layouts.site')
@section('title', 'Pinjaman saya')
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="container-page py-10">
        <p class="eyebrow">Perpustakaanku</p>
        <h1 class="mt-1 font-serif text-3xl font-semibold tracking-tight">Pinjaman saya</h1>
        @include('member._nav')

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
                                                @if ($borrow->returned_at?->isPast())
                                                    <span class="font-medium text-red-700">Terlambat · tenggat {{ $borrow->returned_at->translatedFormat('d M Y') }}</span>
                                                @else
                                                    Tenggat {{ $borrow->returned_at?->translatedFormat('d M Y') }}
                                                @endif
                                                @break
                                            @case('pending') Diajukan {{ $borrow->created_at->translatedFormat('d M Y') }} @break
                                            @case('returned') Dikembalikan · diperbarui {{ $borrow->updated_at->translatedFormat('d M Y') }} @break
                                            @default Diperbarui {{ $borrow->updated_at->translatedFormat('d M Y') }}
                                        @endswitch
                                    </p>
                                </div>
                                <x-borrow-status :status="$borrow->status" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </div>
@endsection
