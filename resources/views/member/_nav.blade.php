<nav class="mt-6 flex gap-1 overflow-x-auto scrollbar-none border-b border-line text-sm" aria-label="Menu anggota">
    @foreach ([['dashboard.index', 'Ringkasan'], ['member.borrows', 'Pinjaman'], ['member.favorites', 'Favorit'], ['notifications.index', 'Notifikasi']] as [$r, $label])
        <a href="{{ route($r) }}" @class(['-mb-px whitespace-nowrap border-b-2 px-3 py-3', 'border-forest font-medium text-ink' => request()->routeIs($r), 'border-transparent text-ink-2 hover:text-ink' => ! request()->routeIs($r)]) @if(request()->routeIs($r)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
    <form action="{{ route('logout') }}" method="POST" class="ml-auto">@csrf
        <button class="whitespace-nowrap px-3 py-3 text-ink-2 hover:text-ink">Keluar</button>
    </form>
</nav>
