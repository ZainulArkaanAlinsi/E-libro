@extends('layouts.admin')
@section('title', 'Dashboard admin')
@section('heading', 'Dashboard')
@section('actions')
    <a href="{{ route('book.create') }}" class="btn-primary h-10 min-h-0"><x-icon name="plus" class="h-4 w-4" /><span class="hidden sm:inline">Tambah buku</span></a>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['Total judul', $counts['books'], 'book', route('book.index')],
            ['Tersedia', $counts['available'], 'check', route('book.index')],
            ['Sedang dipinjam', $counts['borrowed'], 'clipboard', route('dashboard.borrow-list', ['status' => 'borrowed'])],
            ['Terlambat', $counts['overdue'], 'alert', route('dashboard.borrow-list', ['status' => 'borrowed'])],
            ['Anggota', $counts['members'], 'users', route('admin.members')],
            ['Bisa dibaca online', $counts['readable'], 'book-open', route('catalog', ['online' => 1])],
            ['Kategori', $counts['categories'], 'tag', route('admin.categories')],
            ['Permintaan baru', $counts['pending'], 'clock', route('dashboard.borrow-list', ['status' => 'pending'])],
            ['Reservasi aktif', $counts['reservations'], 'clock', route('admin.reservations')],
            ['Denda belum lunas', $counts['fines'], 'alert', route('admin.fines'), true],
        ] as $card)
            @php [$label, $value, $icon, $href] = $card; $isMoney = $card[4] ?? false; @endphp
            <a href="{{ $href }}" class="card group p-4 transition-colors hover:border-forest/30">
                <div class="flex items-center justify-between text-ink-2"><span class="text-sm">{{ $label }}</span><x-icon :name="$icon" class="h-4 w-4 group-hover:text-forest" /></div>
                <p @class(['mt-2 font-serif font-semibold tabular-nums', 'text-3xl' => ! $isMoney, 'text-2xl' => $isMoney, 'text-red-700' => ($label === 'Terlambat' || $isMoney) && $value > 0])>{{ $isMoney ? \App\Support\Money::rupiah($value) : number_format($value) }}</p>
            </a>
        @endforeach
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-[1.6fr_1fr]">
        <section class="card overflow-hidden" aria-labelledby="pending-title">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 id="pending-title" class="font-semibold">Permintaan pinjam menunggu</h2>
                <a href="{{ route('dashboard.borrow-list') }}" class="text-sm text-ink-2 hover:text-ink">Semua peminjaman</a>
            </div>
            @if ($pendingBorrow->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-ink-2">Tidak ada permintaan baru.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($pendingBorrow as $borrow)
                        <li class="flex flex-wrap items-center gap-3 px-5 py-3">
                            <x-cover :book="$borrow->book" class="w-9 shrink-0" sizes="36px" />
                            <div class="min-w-0 flex-1">
                                <p class="font-medium line-clamp-1">{{ $borrow->book->title }}</p>
                                <p class="text-xs text-ink-2">{{ $borrow->user->name }} · {{ $borrow->created_at->diffForHumans() }}</p>
                            </div>
                            <div class="flex gap-2">
                                <form action="{{ route('borrow.decline') }}" method="POST">@csrf @method('PATCH')
                                    <input type="hidden" name="id" value="{{ $borrow->id }}">
                                    <button class="btn-secondary h-9 min-h-0 px-3 text-xs">Tolak</button>
                                </form>
                                <form action="{{ route('borrow.accept') }}" method="POST">@csrf @method('PATCH')
                                    <input type="hidden" name="id" value="{{ $borrow->id }}">
                                    <button class="btn-primary h-9 min-h-0 px-3 text-xs">Setujui</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card overflow-hidden" aria-labelledby="popular-title">
            <div class="border-b border-line px-5 py-4">
                <h2 id="popular-title" class="font-semibold">Paling sering dipinjam</h2>
                <p class="text-xs text-ink-2">Dari layanan analitik Python</p>
            </div>
            @if ($stats === null)
                <p class="px-5 py-10 text-center text-sm text-ink-2">Layanan analitik sedang tidak bisa dihubungi. Angka di atas tetap dihitung langsung dari database.</p>
            @elseif (empty($stats['popular_books']))
                <p class="px-5 py-10 text-center text-sm text-ink-2">Belum ada riwayat peminjaman.</p>
            @else
                <ol class="divide-y divide-line">
                    @foreach ($stats['popular_books'] as $i => $item)
                        <li class="flex items-center gap-3 px-5 py-3 text-sm">
                            <span class="w-5 text-ink-3 tabular-nums">{{ $i + 1 }}</span>
                            <span class="flex-1 line-clamp-1">{{ $item['title'] }}</span>
                            <span class="tabular-nums text-ink-2">{{ $item['borrows'] }}×</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
@endsection
