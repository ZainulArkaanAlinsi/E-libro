@extends('layouts.site')

@php
    $heading = $category ? $category->name : (request()->boolean('online') ? 'Baca online gratis' : 'Katalog buku');
    $isFiltered = filled($filters['q'] ?? null) || request()->hasAny(['sort', 'available', 'online']) || $books->currentPage() > 1;
@endphp

@section('title', $category ? 'Buku '.$category->name : 'Katalog')
@section('description', $category
    ? 'Jelajahi '.$books->total().' buku kategori '.$category->name.' di E-Libro: lihat ketersediaan, baca karya public domain, dan pinjam sebagai anggota.'
    : 'Katalog lengkap E-Libro: cari buku berdasarkan judul, penulis, atau ISBN, saring per kategori, dan temukan bacaan public domain gratis.')
@section('canonical', $category ? route('catalog.category', $category->slug) : route('catalog'))
@if ($isFiltered && ! $category)
    @section('robots', 'noindex,follow')
@endif

@section('content')
    <div class="container-page py-10">
        <nav aria-label="Breadcrumb" class="text-sm text-ink-2">
            <ol class="flex flex-wrap items-center gap-1.5">
                <li><a href="{{ route('home') }}" class="hover:text-ink">Beranda</a></li>
                <li aria-hidden="true">/</li>
                <li>@if ($category)<a href="{{ route('catalog') }}" class="hover:text-ink">Katalog</a>@else<span aria-current="page">Katalog</span>@endif</li>
                @if ($category)<li aria-hidden="true">/</li><li aria-current="page">{{ $category->name }}</li>@endif
            </ol>
        </nav>

        <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-serif text-3xl font-semibold tracking-tight sm:text-4xl">{{ $heading }}</h1>
                <p class="mt-2 text-ink-2">{{ number_format($books->total()) }} judul{{ filled($filters['q'] ?? null) ? ' untuk "'.$filters['q'].'"' : '' }}</p>
            </div>
            <button type="button" class="btn-secondary lg:hidden" data-toggle="filters" aria-expanded="false" aria-controls="filters"><x-icon name="filter" class="h-4 w-4" />Filter</button>
        </div>

        <div class="mt-8 lg:grid lg:grid-cols-[240px_1fr] lg:gap-10">
            <aside id="filters" data-dismissable class="hidden lg:block">
                <form action="{{ $category ? route('catalog.category', $category->slug) : route('catalog') }}" method="GET" class="card space-y-6 p-5 lg:sticky lg:top-24">
                    <div>
                        <label for="f-q" class="label">Cari</label>
                        <input id="f-q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="Judul, penulis, ISBN">
                    </div>
                    <div>
                        <label for="f-sort" class="label">Urutkan</label>
                        <select id="f-sort" name="sort" class="input">
                            @foreach (['newest' => 'Terbaru', 'popular' => 'Paling sering dipinjam', 'rating' => 'Rating tertinggi', 'title' => 'Judul A–Z', 'year' => 'Tahun terbit'] as $value => $label)
                                <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <fieldset class="space-y-3">
                        <legend class="label">Ketersediaan</legend>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="online" value="1" class="h-4 w-4 rounded border-line text-forest focus:ring-forest" @checked(request()->boolean('online'))>Bisa dibaca online</label>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="available" value="1" class="h-4 w-4 rounded border-line text-forest focus:ring-forest" @checked(request()->boolean('available'))>Tersedia dipinjam</label>
                    </fieldset>
                    <button class="btn-primary w-full">Terapkan</button>
                    @if ($isFiltered)
                        <a href="{{ $category ? route('catalog.category', $category->slug) : route('catalog') }}" class="btn-ghost w-full">Reset filter</a>
                    @endif

                    <div class="border-t border-line pt-5">
                        <p class="label">Kategori</p>
                        <ul class="space-y-0.5 text-sm">
                            <li><a href="{{ route('catalog') }}" @class(['flex justify-between rounded-md px-2 py-1.5', 'bg-surface-2 font-medium' => ! $category, 'text-ink-2 hover:text-ink' => $category])>Semua</a></li>
                            @foreach ($categories as $c)
                                <li><a href="{{ route('catalog.category', $c->slug) }}" @class(['flex justify-between rounded-md px-2 py-1.5', 'bg-surface-2 font-medium' => $category?->id === $c->id, 'text-ink-2 hover:text-ink' => $category?->id !== $c->id])>{{ $c->name }} <span class="text-ink-3">{{ $c->books_count }}</span></a></li>
                            @endforeach
                        </ul>
                    </div>
                </form>
            </aside>

            <section aria-label="Hasil katalog" class="mt-6 lg:mt-0">
                @if ($books->isEmpty())
                    <x-empty-state title="Belum ada buku yang cocok" icon="search">Coba kata kunci lain atau hapus filter.</x-empty-state>
                @else
                    <div class="grid grid-cols-2 gap-x-5 gap-y-9 sm:grid-cols-3 xl:grid-cols-4">
                        @foreach ($books as $book)<x-book-card :book="$book" />@endforeach
                    </div>
                    <div class="mt-10">{{ $books->onEachSide(1)->links() }}</div>
                @endif
            </section>
        </div>
    </div>
@endsection
