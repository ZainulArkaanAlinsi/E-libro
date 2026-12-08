@extends('layouts.site')

@section('canonical', route('home'))

@section('content')
    <section class="border-b border-line">
        <div class="container-page grid items-center gap-12 py-14 sm:py-20 lg:grid-cols-[1.1fr_1fr]">
            <div>
                <p class="eyebrow">Perpustakaan digital terbuka</p>
                <h1 class="mt-3 font-serif text-4xl font-semibold leading-[1.1] tracking-tight sm:text-5xl lg:text-[56px]">
                    Temukan buku berikutnya.<br><span class="text-forest">Baca, pinjam, simpan.</span>
                </h1>
                <p class="mt-5 max-w-xl text-lg leading-relaxed text-ink-2">
                    Jelajahi {{ number_format($totals['books']) }} judul di katalog E-Libro. {{ number_format($totals['readable']) }} karya public domain bisa dibaca online tanpa daftar; buku lainnya bisa dipinjam sebagai anggota.
                </p>
                <form action="{{ route('catalog') }}" method="GET" role="search" class="mt-8 flex max-w-xl gap-2">
                    <label for="hero-search" class="sr-only">Cari buku</label>
                    <div class="relative flex-1">
                        <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-ink-3" />
                        <input id="hero-search" name="q" type="search" placeholder="Judul, penulis, atau ISBN" class="input h-12 pl-11 text-base">
                    </div>
                    <button class="btn-primary h-12 px-6">Cari</button>
                </form>
                <div class="mt-6 flex flex-wrap gap-2 text-sm">
                    @foreach ($categories->take(5) as $category)
                        <a href="{{ route('catalog.category', $category->slug) }}" class="rounded-full border border-line bg-surface px-3 py-1.5 text-ink-2 hover:border-forest/40 hover:text-ink">{{ $category->name }}</a>
                    @endforeach
                </div>
            </div>
            <div class="relative hidden lg:block" aria-hidden="true">
                <div class="grid grid-cols-3 items-end gap-4">
                    @foreach ($newest->take(3) as $i => $book)
                        <x-cover :book="$book" :eager="true" @class(['translate-y-6' => $i === 1]) />
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    @if ($readable->isNotEmpty())
        <section class="container-page pt-16">
            <x-section-header eyebrow="Gratis, tanpa daftar" title="Baca online sekarang" :href="route('catalog', ['online' => 1])" />
            <div class="grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($readable as $book)<x-book-card :book="$book" />@endforeach
            </div>
        </section>
    @endif

    <section class="container-page pt-16">
        <x-section-header eyebrow="Baru di katalog" title="Koleksi terbaru" :href="route('catalog')" />
        <div class="grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($newest as $book)<x-book-card :book="$book" />@endforeach
        </div>
    </section>

    @if ($categories->isNotEmpty())
        <section class="container-page pt-16">
            <x-section-header eyebrow="Telusuri" title="Kategori" />
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($categories as $category)
                    <a href="{{ route('catalog.category', $category->slug) }}" class="card group flex items-center justify-between px-4 py-4 transition-colors hover:border-forest/30">
                        <span>
                            <span class="block font-medium">{{ $category->name }}</span>
                            <span class="text-sm text-ink-2">{{ $category->books_count }} judul</span>
                        </span>
                        <x-icon name="arrow-right" class="h-4 w-4 text-ink-3 transition-transform group-hover:translate-x-0.5 group-hover:text-forest" />
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($popular->isNotEmpty())
        <section class="container-page pt-16">
            <x-section-header eyebrow="Sering dipinjam" title="Populer" :href="route('catalog', ['sort' => 'popular'])" />
            <div class="grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($popular as $book)<x-book-card :book="$book" />@endforeach
            </div>
        </section>
    @endif

    <section class="container-page pt-20">
        <div class="overflow-hidden rounded-2xl bg-forest text-white">
            <div class="grid gap-8 p-8 sm:p-12 lg:grid-cols-[1.5fr_1fr] lg:items-center">
                <div>
                    <h2 class="font-serif text-3xl font-semibold tracking-tight">Jadi anggota E-Libro</h2>
                    <p class="mt-3 max-w-xl text-white/80">Pinjam buku fisik, pantau tenggat pengembalian, simpan favorit, dan lanjutkan bacaan dari perangkat mana pun. Gratis.</p>
                </div>
                <div class="flex flex-wrap gap-3 lg:justify-end">
                    @guest
                        <a href="{{ route('sign-up-form') }}" class="btn bg-white text-forest hover:bg-paper">Daftar gratis</a>
                        <a href="{{ route('page', 'services') }}" class="btn border border-white/30 text-white hover:bg-white/10">Lihat layanan</a>
                    @else
                        <a href="{{ route('dashboard.index') }}" class="btn bg-white text-forest hover:bg-paper">Buka perpustakaanku</a>
                    @endguest
                </div>
            </div>
        </div>
    </section>
@endsection

@push('jsonld')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        ['@type' => 'Library', '@id' => route('home').'#library', 'name' => config('app.name', 'E-Libro'), 'url' => route('home')],
        ['@type' => 'WebSite', 'name' => config('app.name', 'E-Libro'), 'url' => route('home'),
            'potentialAction' => ['@type' => 'SearchAction', 'target' => route('catalog').'?q={search_term_string}', 'query-input' => 'required name=search_term_string']],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
</script>
@endpush
