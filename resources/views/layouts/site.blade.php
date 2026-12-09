<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.head')
</head>
<body class="min-h-screen">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[70] focus:rounded-lg focus:bg-forest focus:px-4 focus:py-2 focus:text-white">Lewati ke konten</a>

    <header class="glass sticky top-0 z-40 border-b border-line">
        <div class="container-page flex h-16 items-center gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-serif text-xl font-semibold tracking-tight" aria-label="E-Libro beranda">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-forest text-white"><x-icon name="book-open" class="h-4 w-4" /></span>
                E-Libro
            </a>

            <nav class="ml-6 hidden items-center gap-1 text-sm md:flex" aria-label="Navigasi utama">
                @foreach ([['home', 'Beranda'], ['catalog', 'Katalog']] as [$r, $label])
                    <a href="{{ route($r) }}" @class(['rounded-lg px-3 py-2 transition-colors', 'bg-surface-2 font-medium text-ink' => request()->routeIs($r), 'text-ink-2 hover:text-ink' => ! request()->routeIs($r)])>{{ $label }}</a>
                @endforeach
                <a href="{{ route('catalog', ['online' => 1]) }}" class="rounded-lg px-3 py-2 text-ink-2 transition-colors hover:text-ink">Baca Gratis</a>
                <a href="{{ route('page', 'services') }}" @class(['rounded-lg px-3 py-2 transition-colors', 'bg-surface-2 font-medium text-ink' => request()->is('services'), 'text-ink-2 hover:text-ink' => ! request()->is('services')])>Layanan</a>
            </nav>

            <form action="{{ route('catalog') }}" method="GET" role="search" class="ml-auto hidden lg:block">
                <label for="nav-search" class="sr-only">Cari buku</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-3" />
                    <input id="nav-search" name="q" type="search" value="{{ request('q') }}" placeholder="Cari judul, penulis, ISBN" class="input h-10 min-h-0 w-72 pl-9">
                </div>
            </form>

            <div class="ml-auto flex items-center gap-2 lg:ml-2">
                @auth
                    @unless (auth()->user()->isAdmin())
                        @php($unread = auth()->user()->unreadNotifications()->count())
                        <a href="{{ route('notifications.index') }}" class="btn-ghost relative h-10 min-h-0 w-10 px-0" aria-label="Notifikasi{{ $unread ? ', '.$unread.' belum dibaca' : '' }}">
                            <x-icon name="bell" class="h-5 w-5" />
                            @if ($unread)
                                <span class="absolute right-1 top-1 grid h-4 min-w-4 place-items-center rounded-full bg-red-600 px-1 text-[10px] font-semibold leading-none text-white" aria-hidden="true">{{ $unread > 9 ? '9+' : $unread }}</span>
                            @endif
                        </a>
                    @endunless
                    <a href="{{ route('dashboard.index') }}" class="btn-secondary hidden h-10 min-h-0 sm:inline-flex">
                        <x-icon :name="auth()->user()->isAdmin() ? 'grid' : 'user'" class="h-4 w-4" />
                        {{ auth()->user()->isAdmin() ? 'Admin' : 'Perpustakaanku' }}
                    </a>
                @else
                    <a href="{{ route('sign-in-form') }}" class="btn-ghost hidden h-10 min-h-0 sm:inline-flex">Masuk</a>
                    <a href="{{ route('sign-up-form') }}" class="btn-primary hidden h-10 min-h-0 sm:inline-flex">Daftar Anggota</a>
                @endauth
                <button type="button" class="btn-ghost h-10 min-h-0 w-10 px-0 md:hidden" data-toggle="mobile-menu" aria-expanded="false" aria-controls="mobile-menu" aria-label="Buka menu">
                    <x-icon name="menu" />
                </button>
            </div>
        </div>

        <div id="mobile-menu" data-dismissable class="hidden border-t border-line bg-paper md:hidden">
            <nav class="container-page flex flex-col gap-1 py-3" aria-label="Menu seluler">
                <form action="{{ route('catalog') }}" method="GET" role="search" class="mb-2">
                    <label for="m-search" class="sr-only">Cari buku</label>
                    <input id="m-search" name="q" type="search" placeholder="Cari judul, penulis, ISBN" class="input">
                </form>
                <a href="{{ route('home') }}" class="rounded-lg px-3 py-3 hover:bg-surface-2">Beranda</a>
                <a href="{{ route('catalog') }}" class="rounded-lg px-3 py-3 hover:bg-surface-2">Katalog</a>
                <a href="{{ route('catalog', ['online' => 1]) }}" class="rounded-lg px-3 py-3 hover:bg-surface-2">Baca Gratis</a>
                <a href="{{ route('page', 'services') }}" class="rounded-lg px-3 py-3 hover:bg-surface-2">Layanan</a>
                <a href="{{ route('page', 'about') }}" class="rounded-lg px-3 py-3 hover:bg-surface-2">Tentang</a>
                @auth
                    <form action="{{ route('logout') }}" method="POST">@csrf
                        <button class="w-full rounded-lg px-3 py-3 text-left text-ink-2 hover:bg-surface-2">Keluar</button>
                    </form>
                @else
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <a href="{{ route('sign-in-form') }}" class="btn-secondary">Masuk</a>
                        <a href="{{ route('sign-up-form') }}" class="btn-primary">Daftar</a>
                    </div>
                @endauth
            </nav>
        </div>
    </header>

    <x-toasts />

    <main id="main" @class(['pb-24 md:pb-0' => auth()->check() && ! auth()->user()->isAdmin()])>
        @yield('content')
    </main>

    <footer class="mt-24 border-t border-line bg-surface">
        <div class="container-page grid gap-10 py-12 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="font-serif text-lg font-semibold">E-Libro</p>
                <p class="mt-2 text-sm leading-relaxed text-ink-2">Perpustakaan digital untuk menemukan, membaca, dan meminjam buku.</p>
            </div>
            <div>
                <p class="eyebrow">Jelajahi</p>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a class="text-ink-2 hover:text-ink" href="{{ route('catalog') }}">Katalog</a></li>
                    <li><a class="text-ink-2 hover:text-ink" href="{{ route('catalog', ['online' => 1]) }}">Baca gratis</a></li>
                    <li><a class="text-ink-2 hover:text-ink" href="{{ route('catalog', ['sort' => 'popular']) }}">Populer</a></li>
                </ul>
            </div>
            <div>
                <p class="eyebrow">Perpustakaan</p>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a class="text-ink-2 hover:text-ink" href="{{ route('page', 'about') }}">Tentang</a></li>
                    <li><a class="text-ink-2 hover:text-ink" href="{{ route('page', 'services') }}">Layanan</a></li>
                    <li><a class="text-ink-2 hover:text-ink" href="{{ route('page', 'contact') }}">Kontak</a></li>
                </ul>
            </div>
            <div>
                <p class="eyebrow">Kebijakan</p>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a class="text-ink-2 hover:text-ink" href="{{ route('page', 'policies') }}">Aturan peminjaman & hak cipta</a></li>
                    <li><a class="text-ink-2 hover:text-ink" href="{{ route('page', 'privacy') }}">Privasi</a></li>
                    <li><a class="text-ink-2 hover:text-ink" href="{{ route('page', 'terms') }}">Syarat layanan</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-line">
            <p class="container-page py-5 text-xs text-ink-2">© {{ date('Y') }} E-Libro. Data katalog dari Open Library; bacaan public domain disediakan Internet Archive.</p>
        </div>
    </footer>

    @auth
        @unless (auth()->user()->isAdmin())
            <nav class="glass fixed inset-x-0 bottom-0 z-40 border-t border-line pb-[env(safe-area-inset-bottom)] md:hidden" aria-label="Navigasi anggota">
                <div class="grid grid-cols-4">
                    @foreach ([['home', 'home', 'Beranda'], ['catalog', 'search', 'Katalog'], ['member.borrows', 'clipboard', 'Pinjaman'], ['dashboard.index', 'user', 'Saya']] as [$r, $icon, $label])
                        <a href="{{ route($r) }}" @class(['flex min-h-[56px] flex-col items-center justify-center gap-0.5 text-[11px]', 'text-forest font-semibold' => request()->routeIs($r), 'text-ink-2' => ! request()->routeIs($r)]) @if(request()->routeIs($r)) aria-current="page" @endif>
                            <x-icon :name="$icon" class="h-5 w-5" />{{ $label }}
                        </a>
                    @endforeach
                </div>
            </nav>
        @endunless
    @endauth

    @stack('jsonld')
</body>
</html>
