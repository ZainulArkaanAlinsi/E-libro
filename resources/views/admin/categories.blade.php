@extends('layouts.admin')
@section('title', 'Kategori')
@section('heading', 'Kategori')

@section('content')
    <div class="grid max-w-5xl gap-6 lg:grid-cols-[1fr_320px]">
        <div class="card overflow-hidden">
            @if ($categories->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-ink-2">Belum ada kategori.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($categories as $category)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <div class="flex-1">
                                <a href="{{ route('catalog.category', $category->slug) }}" class="font-medium hover:underline">{{ $category->name }}</a>
                                <p class="text-xs text-ink-2">{{ $category->books_count }} buku · /{{ $category->slug }}</p>
                            </div>
                            <form action="{{ route('admin.categories.destroy', $category) }}" method="POST">@csrf @method('DELETE')
                                <button class="btn-ghost h-9 min-h-0 px-2 text-red-700" data-confirm="Hapus kategori '{{ $category->name }}'? Bukunya tetap ada, hanya tanpa kategori." aria-label="Hapus kategori {{ $category->name }}"><x-icon name="trash" class="h-4 w-4" /></button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
        <form action="{{ route('admin.categories.store') }}" method="POST" class="card h-fit space-y-4 p-5">
            @csrf
            <h2 class="font-semibold">Tambah kategori</h2>
            <div>
                <label for="name" class="label">Nama</label>
                <input id="name" name="name" value="{{ old('name') }}" required class="input">
                @error('name')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <button class="btn-primary w-full">Simpan</button>
        </form>
    </div>
@endsection
