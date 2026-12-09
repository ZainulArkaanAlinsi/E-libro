<!DOCTYPE html>
<html lang="id">
<head>
    @section('robots', 'noindex,nofollow')
    @include('layouts.head')
</head>
<body class="min-h-screen bg-paper">
    @php
        $groups = [
            'Ringkasan' => [['dashboard.index', 'grid', 'Dashboard'], ['admin.reports', 'chart', 'Laporan']],
            'Koleksi' => [['book.index', 'book', 'Buku'], ['admin.categories', 'tag', 'Kategori']],
            'Sirkulasi' => [['dashboard.borrow-list', 'clipboard', 'Peminjaman'], ['admin.reservations', 'clock', 'Reservasi'], ['admin.fines', 'alert', 'Denda'], ['admin.reviews', 'star', 'Ulasan']],
            'Anggota' => [['admin.members', 'users', 'Anggota']],
        ];
    @endphp
    <div class="lg:flex">
        <aside id="admin-nav" data-dismissable class="fixed inset-y-0 left-0 z-50 hidden w-64 flex-col bg-night text-night-text lg:static lg:flex lg:min-h-screen">
            <div class="flex h-16 items-center justify-between px-5">
                <a href="{{ route('dashboard.index') }}" class="flex items-center gap-2 font-serif text-lg font-semibold">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-forest"><x-icon name="book-open" class="h-4 w-4" /></span>
                    E-Libro <span class="rounded bg-night-3 px-1.5 py-0.5 font-sans text-[10px] font-medium uppercase tracking-wider text-night-muted">Admin</span>
                </a>
                <button type="button" class="p-2 text-night-muted lg:hidden" data-toggle="admin-nav" aria-label="Tutup menu"><x-icon name="x" /></button>
            </div>
            <nav class="flex-1 space-y-6 px-3 py-4" aria-label="Navigasi admin">
                @foreach ($groups as $group => $items)
                    <div>
                        <p class="px-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-night-muted">{{ $group }}</p>
                        <ul class="mt-2 space-y-0.5">
                            @foreach ($items as [$r, $icon, $label])
                                @php $active = request()->routeIs($r) || ($r === 'book.index' && request()->routeIs('book.create', 'book.edit')); @endphp
                                <li>
                                    <a href="{{ route($r) }}" @class(['flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors', 'bg-night-3 text-white' => $active, 'text-night-muted hover:bg-night-2 hover:text-white' => ! $active]) @if($active) aria-current="page" @endif>
                                        <x-icon :name="$icon" class="h-4 w-4" />{{ $label }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-night-muted">Situs</p>
                    <a href="{{ route('home') }}" class="mt-2 flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-night-muted hover:bg-night-2 hover:text-white">
                        <x-icon name="globe" class="h-4 w-4" />Lihat situs publik
                    </a>
                </div>
            </nav>
            <div class="border-t border-night-3 p-4">
                <p class="truncate text-sm font-medium">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs text-night-muted">{{ auth()->user()->email }}</p>
                <form action="{{ route('logout') }}" method="POST" class="mt-3">@csrf
                    <button class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-night-muted hover:bg-night-2 hover:text-white"><x-icon name="logout" class="h-4 w-4" />Keluar</button>
                </form>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="glass sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line px-4 sm:px-6 lg:px-8">
                <button type="button" class="btn-ghost h-10 min-h-0 w-10 px-0 lg:hidden" data-toggle="admin-nav" aria-expanded="false" aria-label="Buka menu admin"><x-icon name="menu" /></button>
                <h1 class="font-serif text-lg font-semibold">@yield('heading')</h1>
                <div class="ml-auto flex items-center gap-2">@yield('actions')</div>
            </header>
            <x-toasts />
            <main id="main" class="px-4 py-6 sm:px-6 lg:px-8">
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
