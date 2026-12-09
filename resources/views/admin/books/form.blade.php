@extends('layouts.admin')
@php $editing = $book->exists; @endphp
@section('title', $editing ? 'Edit buku' : 'Tambah buku')
@section('heading', $editing ? 'Edit buku' : 'Tambah buku')

@section('content')
    <form action="{{ $editing ? route('book.update', $book->slug) : route('book.store') }}" method="POST" enctype="multipart/form-data" class="grid max-w-5xl gap-6 lg:grid-cols-[1fr_280px]" novalidate>
        @csrf
        <div class="card space-y-5 p-5 sm:p-6">
            @if ($errors->any())
                <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-900">Periksa kembali isian yang ditandai.</div>
            @endif

            @php
                $field = fn ($name) => old($name, $book->{$name});
            @endphp
            <div>
                <label for="title" class="label">Judul</label>
                <input id="title" name="title" value="{{ $field('title') }}" required class="input">
                @error('title')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="author" class="label">Penulis</label>
                    <input id="author" name="author" value="{{ $field('author') }}" required class="input">
                    @error('author')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="category_id" class="label">Kategori</label>
                    <select id="category_id" name="category_id" class="input">
                        <option value="">— Tanpa kategori —</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) $field('category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="published_year" class="label">Tahun terbit</label>
                    <input id="published_year" name="published_year" type="number" inputmode="numeric" value="{{ $field('published_year') }}" required class="input">
                    @error('published_year')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="page_count" class="label">Jumlah halaman</label>
                    <input id="page_count" name="page_count" type="number" inputmode="numeric" min="1" value="{{ $field('page_count') }}" required class="input">
                    @error('page_count')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                @unless ($book->exists)
                    <div>
                        <label for="copies" class="label">Jumlah eksemplar</label>
                        <input id="copies" name="copies" type="number" inputmode="numeric" min="1" max="50" value="{{ old('copies', 1) }}" required class="input" aria-describedby="copies-hint">
                        <p id="copies-hint" class="mt-1.5 text-sm text-ink-2">Bisa ditambah lagi nanti dari halaman edit buku.</p>
                        @error('copies')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                @endunless
                <div>
                    <label for="publisher" class="label">Penerbit <span class="font-normal text-ink-2">(opsional)</span></label>
                    <input id="publisher" name="publisher" value="{{ $field('publisher') }}" class="input">
                    @error('publisher')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="isbn" class="label">ISBN <span class="font-normal text-ink-2">(opsional)</span></label>
                    <input id="isbn" name="isbn" value="{{ $field('isbn') }}" class="input" placeholder="9780140449136">
                    @error('isbn')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="description" class="label">Deskripsi</label>
                <textarea id="description" name="description" rows="6" required class="input py-2">{{ $field('description') }}</textarea>
                @error('description')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>

            <fieldset class="rounded-xl border border-line p-4">
                <legend class="px-1 text-sm font-medium">Akses digital</legend>
                <div class="space-y-2">
                    @foreach (\App\Models\Book::ACCESS_TYPES as $value => $label)
                        <label class="flex items-start gap-2 text-sm">
                            <input type="radio" name="access_type" value="{{ $value }}" class="mt-0.5 h-4 w-4 border-line text-forest focus:ring-forest" @checked(old('access_type', $book->access_type ?? 'physical_only') === $value)>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <div class="mt-4">
                    <label for="ia_identifier" class="label">Identifier Internet Archive</label>
                    <input id="ia_identifier" name="ia_identifier" value="{{ $field('ia_identifier') }}" class="input" placeholder="mis. frankensteinormo00shel_8">
                    <p class="mt-1.5 text-xs text-ink-2">Pilih “Public domain” hanya bila hak ciptanya sudah habis atau lisensinya membolehkan dibaca publik. Mengunggah PDF/EPUB tidak berarti boleh dibagikan.</p>
                    @error('ia_identifier')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
            </fieldset>
        </div>

        <div class="space-y-6">
            <div class="card p-5">
                <p class="label">Sampul</p>
                <x-cover :book="$book" class="w-full" sizes="280px" />
                <label for="image" class="sr-only">Unggah sampul</label>
                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp" class="mt-3 block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-surface-2 file:px-3 file:py-2 file:text-sm">
                <p class="mt-1.5 text-xs text-ink-2">JPG, PNG, GIF, atau WEBP, maks. 2 MB.{{ $editing ? ' Kosongkan bila tidak diganti.' : '' }}</p>
                @error('image')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div class="card p-5">
                <input type="hidden" name="is_published" value="0">
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" name="is_published" value="1" class="mt-0.5 h-4 w-4 rounded border-line text-forest focus:ring-forest" @checked(old('is_published', $book->is_published ?? true))>
                    <span><span class="font-medium">Tampilkan di katalog publik</span><span class="block text-xs text-ink-2">Bila dimatikan, buku tidak muncul di katalog, pencarian, maupun sitemap.</span></span>
                </label>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('book.index') }}" class="btn-secondary flex-1">Batal</a>
                <button class="btn-primary flex-1">{{ $editing ? 'Simpan' : 'Tambah buku' }}</button>
            </div>
        </div>
    </form>

    @if ($editing)
        @include('admin.books._copies')
    @endif
@endsection
