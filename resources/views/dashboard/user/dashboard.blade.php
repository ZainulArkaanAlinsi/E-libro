@extends('layout.app')

@section('title')
Perpustakaan Digital
@endsection

@section('content')
<div class="min-h-screen bg-gray-100">
    <!-- Sidebar & Main Content Layout -->
    <div class="container px-4 py-8 mx-auto">
        <!-- Welcome Banner -->
        <div
            class="mb-8 overflow-hidden shadow-2xl bg-gradient-to-br from-pink-300 to-indigo-300 rounded-3xl welcome-banner">
            <div class="relative p-8">
                <!-- Decorative Elements -->
                <div class="absolute top-0 right-0 w-56 h-56 opacity-20">
                    <svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
                        <path fill="#FFFFFF"
                            d="M46.5,-57.5C59.1,-45.7,67.6,-30.2,72.4,-12.9C77.2,4.5,78.3,23.8,70.1,38.2C61.9,52.6,44.3,62.1,26.1,67.8C7.9,73.6,-10.9,75.5,-29.1,70.2C-47.3,64.9,-65,52.3,-74.4,34.9C-83.8,17.5,-84.9,-4.7,-78.1,-23.8C-71.4,-43,-56.7,-59.1,-40.4,-69.3C-24,-79.5,-6,-83.8,8.9,-94C33.8,-94.5,34,-69.3,46.5,-57.5Z"
                            transform="translate(100 100)" />
                    </svg>
                </div>

                <div class="relative z-10 flex flex-col items-center justify-between md:flex-row">
                    <div>
                        <h1 class="mb-2 text-4xl font-extrabold text-gray-900">Halo, {{ auth()->user()->name }}!</h1>
                        <p class="text-lg text-gray-700">Selamat datang di Perpustakaan Digital Anda</p>
                    </div>

                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="grid grid-cols-1 gap-8">
            <!-- Collection Card -->
            <div class="overflow-hidden bg-white shadow-sm rounded-2xl">
                <!-- Card Header with Search -->
                <div class="p-6 border-b border-gray-100">
                    <div class="flex flex-col items-center justify-between gap-4 sm:flex-row">
                        <h2 class="flex items-center gap-2 text-2xl font-bold text-gray-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-blue-500" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            Koleksi Buku
                        </h2>

                        <div class="relative w-full sm:w-72">
                            <input type="text" placeholder="Cari judul, penulis..."
                                class="w-full py-2 pl-10 pr-4 border border-gray-200 rounded-full bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                class="h-5 w-5 absolute left-3 top-2.5 text-gray-400" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Books Grid View (Alternative to Table) -->
                <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-2 lg:grid-cols-3">
                    @if ($books->count() === 0)
                    <div class="flex flex-col items-center justify-center py-12 text-center col-span-full">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-16 h-16 text-gray-300" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                        </svg>
                        <h3 class="mt-4 text-xl font-medium text-gray-600">Tidak ada buku yang ditemukan</h3>
                        <p class="mt-2 text-gray-500">Coba ubah filter pencarian Anda</p>
                    </div>
                    @endif

                    @foreach ($books as $book)
                    <div
                        class="overflow-hidden transition-shadow bg-white border border-gray-100 shadow-sm rounded-xl hover:shadow-md book-card">
                        <div class="aspect-[2/3] relative overflow-hidden rounded-xl shadow-lg border border-gray-200">
                            <img src={{ asset('storage/book-images/' . $book->image) }} alt="{{ $book->title }}"
                            class="absolute inset-0 object-cover w-full h-full transition-transform duration-500 ease-in-out transform hover:scale-110 book-image">

                            <div
                                class="absolute inset-0 flex flex-col justify-end p-4 bg-gradient-to-t from-black/90 via-black/50 to-transparent">
                                <div class="p-2 rounded-lg backdrop-blur-md bg-black/30">
                                    <span
                                        class="inline-flex items-center px-3 py-1 text-xs font-semibold text-white bg-blue-500 rounded-full shadow">
                                        {{ $book->published_year }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="p-4">
                            <h3 class="font-bold text-gray-900 line-clamp-1">{{ $book->title }}</h3>
                            <p class="mt-1 text-sm text-gray-600">{{ $book->author }}</p>

                            <div class="flex gap-2 mt-4">
                                <a href={{ route('book.show', $book->slug) }}
                                    class="flex items-center justify-center flex-1 gap-1 py-2 text-blue-700 transition rounded-lg bg-blue-50 hover:bg-blue-100 animated-button">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <span>Lihat</span>
                                </a>

                                @if ($book->status === 'available')
                                <a href={{ route('dashboard.borrow', $book->slug) }}
                                    class="flex items-center justify-center flex-1 gap-1 py-2 transition rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 animated-button">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 15l-2 2m-4-4h7m-7 0a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" />
                                    </svg>
                                    <span>Pinjam</span>
                                </a>
                                @else
                                <button disabled
                                    class="flex items-center justify-center flex-1 gap-1 py-2 text-gray-400 rounded-lg cursor-not-allowed bg-gray-50">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Dipinjam</span>
                                </button>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50">
                    <div class="flex flex-col items-center justify-between gap-4 sm:flex-row">
                        <p class="text-sm text-gray-500">
                            Menampilkan {{ $books->firstItem() ?? 0 }} sampai {{ $books->lastItem() ?? 0 }} dari {{
                            $books->total() }} buku
                        </p>

                        <!-- Page Numbers -->
                        <div class="flex items-center">
                            <!-- Previous Button -->
                            @if ($books->onFirstPage())
                            <span
                                class="flex items-center justify-center text-gray-400 bg-gray-100 rounded-l-lg cursor-not-allowed h-9 w-9">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 19l-7-7 7-7" />
                                </svg>
                            </span>
                            @else
                            <a href={{ $books->previousPageUrl() }}
                                class="flex items-center justify-center text-blue-600 transition bg-white border border-gray-200 rounded-l-lg h-9 w-9 hover:bg-blue-50 pagination-button">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 19l-7-7 7-7" />
                                </svg>
                            </a>
                            @endif

                            @php
                            $currentPage = $books->currentPage();
                            $lastPage = $books->lastPage();
                            $maxVisiblePages = 3;

                            if ($lastPage <= ceil($maxVisiblePages / 2)) { $startPage=1; $endPage=$maxVisiblePages; }
                                else { if ($currentPage>= $lastPage - floor($maxVisiblePages / 2)) {
                                $startPage = $lastPage - $maxVisiblePages + 1;
                                $endPage = $lastPage;
                                } elseif ($currentPage >= floor($maxVisiblePages / 2)) {
                                $startPage = $currentPage - floor($maxVisiblePages / 2);
                                $endPage = $currentPage + floor($maxVisiblePages / 2);
                                } else {
                                $startPage = 1;
                                $endPage = $maxVisiblePages;
                                }
                                }
                                @endphp

                                @if ($startPage > 1)
                                <a href="{{ $books->url(1) }}"
                                    class="flex items-center justify-center text-blue-600 transition bg-white border-t border-b border-gray-200 h-9 w-9 hover:bg-blue-50 pagination-button">1</a>
                                @if ($startPage > 2)
                                <span
                                    class="flex items-center justify-center text-gray-600 bg-white border-t border-b border-gray-200 h-9 w-9">...</span>
                                @endif
                                @endif

                                @for ($i = $startPage; $i <= $endPage && $i <=$lastPage; $i++) @if ($i==$currentPage)
                                    <span
                                    class="flex items-center justify-center font-medium text-white bg-blue-600 border border-blue-600 h-9 w-9">
                                    {{ $i }}</span>
                                    @else
                                    <a href="{{ $books->url($i) }}"
                                        class="flex items-center justify-center text-blue-600 transition bg-white border-t border-b border-gray-200 h-9 w-9 hover:bg-blue-50 pagination-button">{{
                                        $i }}</a>
                                    @endif
                                    @endfor

                                    @if ($endPage < $lastPage) @if ($endPage < $lastPage - 1) <span
                                        class="flex items-center justify-center text-gray-600 bg-white border-t border-b border-gray-200 h-9 w-9">
                                        ...</span>
                                        @endif
                                        <a href="{{ $books->url($lastPage) }}"
                                            class="flex items-center justify-center text-blue-600 transition bg-white border-t border-b border-gray-200 h-9 w-9 hover:bg-blue-50 pagination-button">{{
                                            $lastPage }}</a>
                                        @endif

                                        <!-- Next Button -->
                                        @if ($books->hasMorePages())
                                        <a href="{{ $books->nextPageUrl() }}"
                                            class="flex items-center justify-center text-blue-600 transition bg-white border border-gray-200 rounded-r-lg h-9 w-9 hover:bg-blue-50 pagination-button">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M9 5l7 7-7 7" />
                                            </svg>
                                        </a>
                                        @else
                                        <span
                                            class="flex items-center justify-center text-gray-400 bg-gray-100 rounded-r-lg cursor-not-allowed h-9 w-9">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M9 5l7 7-7 7" />
                                            </svg>
                                        </span>
                                        @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('styles')
<style>
    /* Animasi untuk Welcome Banner */
    .welcome-banner {
        animation: fadeInScale 1s ease-in-out;
    }

    @keyframes fadeInScale {
        0% {
            opacity: 0;
            transform: scale(0.95);
        }

        100% {
            opacity: 1;
            transform: scale(1);
        }
    }

    /* Animasi untuk Card Buku */
    .book-card {
        transition: transform 0.3s ease-in-out, box-shadow 0.3s ease-in-out;
    }

    .book-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
    }

    /* Animasi untuk Gambar Buku */
    .book-image {
        transition: transform 0.3s ease-in-out;
    }

    .book-image:hover {
        transform: scale(1.1);
    }

    /* Animasi untuk Tombol */
    .animated-button {
        transition: transform 0.2s ease-in-out, background-color 0.2s ease-in-out;
    }

    .animated-button:hover {
        transform: scale(1.05);
        background-color: #3B82F6;
        color: white;
    }

    /* Animasi untuk Pagination Button */
    .pagination-button {
        transition: background-color 0.2s ease-in-out, color 0.2s ease-in-out;
    }

    .pagination-button:hover {
        background-color: #3B82F6;
        color: white;
    }
</style>
@endsection

@section('js')
@if (session('success'))
<script>
    Toastify({
        text: "{{ session('success') }}",
        duration: 3000,
        close: true,
        gravity: "top",
        position: "right",
        stopOnFocus: true,
        style: {
            background: "linear-gradient(to right, #3B82F6, #4F46E5)",
            borderRadius: "12px",
            boxShadow: "0 8px 16px rgba(59, 130, 246, 0.15)",
            padding: "16px 24px",
        },
        onClick: function() {}
    }).showToast();
</script>
@endif
@if ($errors->any())
@foreach ($errors->all() as $error)
<script>
    Toastify({
        text: "{{ $error }}",
        duration: 3000,
        close: true,
        gravity: "top",
        position: "right",
        stopOnFocus: true,
        style: {
            background: "linear-gradient(to right, #EF4444, #F59E0B)",
            borderRadius: "12px",
            boxShadow: "0 8px 16px rgba(239, 68, 68, 0.15)",
            padding: "16px 24px",
        },
        onClick: function() {}
    }).showToast();
</script>
@endforeach
@endif
@endsection
