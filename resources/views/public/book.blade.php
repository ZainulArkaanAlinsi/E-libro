@extends('layouts.site')

@section('title', $book->title.' — '.$book->author)
@section('description', $book->metaDescription())
@section('canonical', route('book.show', $book->slug))
@section('og_type', 'book')
@section('og_image', filled($book->image) ? $book->cover_url : asset('icon.svg'))

@section('content')
    <div class="container-page py-10">
        <nav aria-label="Breadcrumb" class="text-sm text-ink-2">
            <ol class="flex flex-wrap items-center gap-1.5">
                <li><a href="{{ route('home') }}" class="hover:text-ink">Beranda</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('catalog') }}" class="hover:text-ink">Katalog</a></li>
                @if ($book->category)
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('catalog.category', $book->category->slug) }}" class="hover:text-ink">{{ $book->category->name }}</a></li>
                @endif
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="line-clamp-1 max-w-[16rem] text-ink">{{ $book->title }}</li>
            </ol>
        </nav>

        <article class="mt-8 grid gap-10 lg:grid-cols-[300px_1fr] lg:gap-16">
            <div class="mx-auto w-48 sm:w-60 lg:w-full">
                <x-cover :book="$book" :eager="true" sizes="300px" />
            </div>

            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <x-access-badge :book="$book" />
                    @if ($book->category)
                        <a href="{{ route('catalog.category', $book->category->slug) }}" class="chip border border-line text-ink-2 hover:text-ink">{{ $book->category->name }}</a>
                    @endif
                </div>
                <h1 class="mt-4 font-serif text-3xl font-semibold leading-tight tracking-tight sm:text-[42px]">{{ $book->title }}</h1>
                <p class="mt-3 text-lg text-ink-2">oleh <span class="text-ink">{{ $book->author }}</span></p>
                @if ($book->rating_count)
                    <a href="#ulasan" class="mt-3 inline-flex items-center gap-2 text-sm text-ink-2 hover:text-ink">
                        <x-stars :rating="$book->rating_avg" />
                        <span class="font-medium text-ink">{{ number_format($book->rating_avg, 1, ',', '') }}</span>
                        · {{ $book->rating_count }} ulasan
                    </a>
                @endif

                {{-- Aksi utama: hanya yang benar-benar bisa dilakukan. --}}
                <div class="mt-8 flex flex-wrap gap-3">
                    @if ($book->isReadableOnline())
                        <a href="{{ route('read', $book->slug) }}" class="btn-primary h-12 px-6"><x-icon name="book-open" class="h-4 w-4" />Baca online gratis</a>
                    @endif

                    @auth
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('book.edit', $book->slug) }}" class="btn-secondary h-12"><x-icon name="pencil" class="h-4 w-4" />Edit buku</a>
                        @elseif ($myBorrow)
                            <span class="btn-secondary h-12 cursor-default">
                                <x-icon name="clock" class="h-4 w-4" />
                                {{ $myBorrow->status === 'pending' ? 'Permintaan pinjam menunggu persetujuan' : 'Sedang kamu pinjam · kembali '.$myBorrow->returned_at?->libraryTime()->translatedFormat('d M Y') }}
                            </span>
                        @elseif ($myReservation?->isHeld())
                            <form action="{{ route('borrow.request', $book->id) }}" method="POST">@csrf
                                <button class="btn-primary h-12 px-6"><x-icon name="check" class="h-4 w-4" />Ambil reservasi · ajukan pinjam</button>
                            </form>
                        @elseif ($myReservation)
                            <span class="btn-secondary h-12 cursor-default"><x-icon name="clock" class="h-4 w-4" />Kamu antrean ke-{{ $myReservation->queuePosition() }}</span>
                            <form action="{{ route('reservation.destroy', $myReservation) }}" method="POST">@csrf @method('DELETE')
                                <button class="btn-ghost h-12" data-confirm="Batalkan reservasi buku ini?">Batalkan reservasi</button>
                            </form>
                        @elseif ($book->isAvailable())
                            <form action="{{ route('borrow.request', $book->id) }}" method="POST">@csrf
                                <button class="{{ $book->isReadableOnline() ? 'btn-secondary' : 'btn-primary' }} h-12 px-6"><x-icon name="clipboard" class="h-4 w-4" />Pinjam buku fisik</button>
                            </form>
                        @else
                            <form action="{{ route('reservation.store', $book) }}" method="POST">@csrf
                                <button class="{{ $book->isReadableOnline() ? 'btn-secondary' : 'btn-primary' }} h-12 px-6"><x-icon name="clock" class="h-4 w-4" />Pesan buku ini</button>
                            </form>
                        @endif

                        @unless (auth()->user()->isAdmin())
                            <form action="{{ route('favorite.toggle', $book) }}" method="POST">@csrf
                                <button class="btn-secondary h-12 w-12 px-0" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}" aria-label="{{ $isFavorite ? 'Hapus dari favorit' : 'Simpan ke favorit' }}">
                                    <x-icon name="heart" @class(['h-5 w-5', 'fill-red-600 text-red-600' => $isFavorite]) />
                                </button>
                            </form>
                        @endunless
                    @else
                        <a href="{{ route('sign-in-form') }}" class="btn-secondary h-12">{{ $book->isAvailable() ? 'Masuk untuk meminjam' : 'Masuk untuk memesan' }}</a>
                    @endauth
                </div>

                <p class="mt-3 text-sm text-ink-2">
                    @if ($myReservation?->isHeld())
                        Buku ini disimpan untukmu sampai {{ $myReservation->expires_at->libraryTime()->translatedFormat('d M Y, H:i T') }}. Lewat dari itu, giliran pemesan berikutnya.
                    @elseif ($book->isReadableOnline())
                        Karya public domain — dibaca langsung lewat Internet Archive, tanpa akun.
                    @elseif ($book->isAvailable())
                        @if ($book->circulatingCopiesCount() > 1)
                            {{ $book->availableCopiesCount() }} dari {{ $book->circulatingCopiesCount() }} eksemplar tersedia.
                        @endif
                        Tersedia untuk peminjaman fisik selama {{ config('library.loan_days') }} hari. Terlambat dikenai denda {{ \App\Support\Money::rupiah(config('library.fine_per_day')) }} per hari.
                    @else
                        Buku fisik sedang dipinjam{{ $queueLength ? ' · '.$queueLength.' orang dalam antrean' : '' }}. Pesan untuk masuk antrean; buku disimpan {{ config('library.hold_days') }} hari begitu tiba giliranmu.
                    @endif
                </p>

                <section class="mt-10" aria-labelledby="about-book">
                    <h2 id="about-book" class="eyebrow">Tentang buku ini</h2>
                    <div class="prose-book mt-3 max-w-2xl font-serif text-[17px] text-ink">
                        <p>{{ $book->description }}</p>
                    </div>
                </section>

                <section class="mt-10" aria-labelledby="details">
                    <h2 id="details" class="eyebrow">Detail</h2>
                    <dl class="mt-3 grid max-w-2xl grid-cols-2 gap-px overflow-hidden rounded-xl border border-line bg-line sm:grid-cols-3">
                        @foreach (array_filter([
                            'Penulis' => $book->author,
                            'Tahun terbit' => $book->published_year,
                            'Halaman' => $book->page_count ? number_format($book->page_count) : null,
                            'Penerbit' => $book->publisher,
                            'ISBN' => $book->isbn,
                            'Kategori' => $book->category?->name,
                        ]) as $label => $value)
                            <div class="bg-surface p-4">
                                <dt class="text-xs text-ink-2">{{ $label }}</dt>
                                <dd class="mt-1 text-sm font-medium">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    @if ($book->sourceUrl())
                        <p class="mt-3 text-xs text-ink-2">Sumber salinan digital: <a href="{{ $book->sourceUrl() }}" class="underline hover:text-ink" rel="noopener" target="_blank">Internet Archive</a></p>
                    @endif
                </section>
            </div>
        </article>

        @include('public._reviews')

        @if (collect($recommendations)->isNotEmpty())
            <section class="mt-20" aria-labelledby="similar">
                <x-section-header eyebrow="Mungkin kamu suka" title="Buku serupa" />
                <div id="similar" class="grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach ($recommendations as $rec)
                        @php
                            $img = $rec['image'] ?? null;
                            $src = $img && preg_match('#^(https?:|data:)#', $img) ? $img : ($img ? asset('storage/book-images/'.$img) : null);
                        @endphp
                        <article class="group relative">
                            <div class="aspect-[2/3] overflow-hidden rounded-md bg-surface-2 shadow-book">
                                @if ($src)<img src="{{ $src }}" alt="Sampul buku {{ $rec['title'] }}" loading="lazy" decoding="async" width="300" height="450" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]">@endif
                            </div>
                            <h3 class="mt-3 font-serif text-[15px] font-semibold leading-snug line-clamp-2">
                                <a href="{{ route('book.show', $rec['slug']) }}" class="after:absolute after:inset-0">{{ $rec['title'] }}</a>
                            </h3>
                            <p class="mt-1 text-sm text-ink-2 line-clamp-1">{{ $rec['author'] ?? '' }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection

@push('jsonld')
@php
    $bookLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Book',
        '@id' => route('book.show', $book->slug).'#book',
        'name' => $book->title,
        'author' => array_map(fn ($name) => ['@type' => 'Person', 'name' => trim($name)], explode(',', $book->author)),
        'datePublished' => $book->published_year ? (string) $book->published_year : null,
        'numberOfPages' => $book->page_count ?: null,
        'isbn' => $book->isbn,
        'publisher' => $book->publisher ? ['@type' => 'Organization', 'name' => $book->publisher] : null,
        'image' => filled($book->image) ? $book->cover_url : null,
        'description' => \Illuminate\Support\Str::limit($book->description, 300),
        'genre' => $book->category?->name,
        'url' => route('book.show', $book->slug),
        'isAccessibleForFree' => $book->isReadableOnline() ?: null,
        'aggregateRating' => $book->rating_count ? [
            '@type' => 'AggregateRating',
            'ratingValue' => $book->rating_avg,
            'ratingCount' => $book->rating_count,
            'bestRating' => 5,
            'worstRating' => 1,
        ] : null,
    ], fn ($v) => $v !== null && $v !== '');
    $crumbs = [['Beranda', route('home')], ['Katalog', route('catalog')]];
    if ($book->category) { $crumbs[] = [$book->category->name, route('catalog.category', $book->category->slug)]; }
    $crumbs[] = [$book->title, route('book.show', $book->slug)];
    $breadcrumbLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => array_map(fn ($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1]], $crumbs, array_keys($crumbs)),
    ];
@endphp
<script type="application/ld+json">{!! json_encode($bookLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
<script type="application/ld+json">{!! json_encode($breadcrumbLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
