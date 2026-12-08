@extends('layouts.admin')
@section('title', 'Kelola buku')
@section('heading', 'Buku')
@section('actions')
    <a href="{{ route('book.create') }}" class="btn-primary h-10 min-h-0"><x-icon name="plus" class="h-4 w-4" /><span class="hidden sm:inline">Tambah buku</span></a>
@endsection

@section('content')
    <form action="{{ route('book.index') }}" method="GET" role="search" class="flex max-w-md gap-2">
        <label for="q" class="sr-only">Cari buku</label>
        <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Cari judul, penulis, ISBN" class="input">
        <button class="btn-secondary">Cari</button>
    </form>

    @if ($books->isEmpty())
        <x-empty-state class="mt-6" title="Belum ada buku">Tambahkan buku pertama atau jalankan <code>php artisan books:import</code>.</x-empty-state>
    @else
        <div class="card mt-6 overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="border-b border-line bg-surface-2 text-xs uppercase tracking-wider text-ink-2">
                    <tr><th class="px-4 py-3 font-medium">Buku</th><th class="px-4 py-3 font-medium">Kategori</th><th class="px-4 py-3 font-medium">Tahun</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3 text-right font-medium">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($books as $book)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <x-cover :book="$book" class="w-9 shrink-0" sizes="36px" />
                                    <div class="min-w-0">
                                        <a href="{{ route('book.show', $book->slug) }}" class="font-medium hover:underline line-clamp-1">{{ $book->title }}</a>
                                        <p class="text-xs text-ink-2 line-clamp-1">{{ $book->author }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-ink-2">{{ $book->category?->name ?? '—' }}</td>
                            <td class="px-4 py-3 tabular-nums text-ink-2">{{ $book->published_year }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <x-access-badge :book="$book" />
                                    @unless ($book->is_published)<span class="chip bg-surface-2 text-ink-2">Draf</span>@endunless
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('book.edit', $book->slug) }}" class="btn-secondary h-9 min-h-0 px-3 text-xs"><x-icon name="pencil" class="h-3.5 w-3.5" />Edit</a>
                                    <form action="{{ route('book.delete', $book->slug) }}" method="POST">@csrf @method('DELETE')
                                        <button class="btn-secondary h-9 min-h-0 px-3 text-xs text-red-700" data-confirm="Hapus '{{ $book->title }}' beserta riwayat peminjamannya?" aria-label="Hapus {{ $book->title }}"><x-icon name="trash" class="h-3.5 w-3.5" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $books->links() }}</div>
    @endif
@endsection
