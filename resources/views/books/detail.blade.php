@extends('layout.app')

@section('title')
Detail Book
@endsection

@section('content')
<style>
    /* Custom animation keyframes */
    @keyframes float {
        0% {
            transform: translateY(0px);
        }

        50% {
            transform: translateY(-10px);
        }

        100% {
            transform: translateY(0px);
        }
    }

    @keyframes shine {
        0% {
            transform: translateX(-100%);
        }

        100% {
            transform: translateX(200%);
        }
    }

    .animate-float {
        animation: float 6s ease-in-out infinite;
    }

    .animate-shine {
        overflow: hidden;
        position: relative;
    }

    .animate-shine::after {
        content: '';
        position: absolute;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
        transform: translateX(-100%);
        animation: shine 3s infinite;
    }
</style>

<section class="container max-w-6xl px-4 py-8 mx-auto">
    <div class="absolute top-0 left-0 w-full h-64 bg-gradient-to-b from-primary/20 to-transparent -z-10"></div>

    <div class="relative flex items-center justify-between mb-8">
        <button type="button" onclick="window.history.back();"
            class="flex items-center gap-2 px-5 py-3 font-medium text-gray-800 transition-all duration-300 transform border rounded-full shadow-lg group bg-white/90 backdrop-blur-sm hover:bg-primary hover:text-white hover:scale-105 border-primary/20">
            <svg xmlns="http://www.w3.org/2000/svg"
                class="w-5 h-5 transition-all duration-300 group-hover:-translate-x-1" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 12H5M12 19l-7-7 7-7" />
            </svg>
            <span>Return to Library</span>
        </button>
    </div>

    <div
        class="overflow-hidden transition-all duration-500 transform border shadow-2xl bg-white/80 backdrop-blur-lg rounded-2xl">
        <div
            class="relative px-8 py-6 overflow-hidden border-b bg-gradient-to-r from-primary/20 via-primary/30 to-primary/20 border-primary/30 animate-shine">
            <h1 class="text-3xl font-bold tracking-tight text-gray-800 md:text-4xl lg:text-5xl">
                {{ $book->title }}
            </h1>
            <p class="mt-2 italic text-gray-600">
                A literary masterpiece by {{ $book->author }}
            </p>
        </div>

        <div class="p-8">
            <div class="grid grid-cols-1 gap-12 lg:grid-cols-2">
                <!-- Book image column -->
                <div class="flex justify-center transition-all duration-700 transform translate-y-0 opacity-100">
                    <div class="relative group">
                        <div
                            class="relative overflow-hidden transition-all duration-500 transform shadow-2xl rounded-2xl group-hover:scale-105 animate-float">
                            <img src="{{ $book->cover_url }}" alt="{{ $book->title }}"
                            class="object-cover w-full h-auto transition-transform duration-700 rounded-2xl group-hover:scale-110">
                            <div
                                class="absolute inset-0 transition-opacity duration-500 opacity-0 bg-gradient-to-t from-black/60 via-transparent to-transparent group-hover:opacity-100">
                            </div>
                        </div>
                        <div
                            class="absolute flex items-center gap-2 px-5 py-3 font-bold text-white transition-all duration-300 transform shadow-xl -bottom-4 -right-4 bg-gradient-to-r from-blue-600 to-blue-500 rounded-2xl rotate-2 group-hover:rotate-6">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M 4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                            </svg>
                            <span>{{ $book->page_count }} pages</span>
                        </div>
                        <div
                            class="absolute flex items-center gap-2 px-5 py-3 font-bold text-white transition-all duration-300 transform shadow-xl -top-4 -left-4 bg-gradient-to-r from-amber-500 to-amber-400 rounded-2xl -rotate-2 group-hover:-rotate-6">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            <span>{{ $book->published_year }}</span>
                        </div>
                    </div>
                </div>

                <!-- Book details column -->
                <div
                    class="flex flex-col gap-8 transition-all duration-700 delay-200 transform translate-y-0 opacity-100">
                    <div class="flex items-center gap-5 transition-all duration-500 delay-300">
                        <div
                            class="p-4 text-white transition-all duration-300 transform shadow-lg bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl group hover:scale-110">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                class="w-8 h-8 transition-all duration-300 group-hover:rotate-12" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold tracking-wider text-gray-500 uppercase">Author</h2>
                            <p class="text-2xl font-semibold text-gray-800">{{ $book->author }}</p>
                        </div>
                    </div>

                    <div class="mt-4 transition-all duration-500 delay-400">
                        <h2 class="flex items-center gap-3 mb-4 text-xl font-bold text-gray-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-blue-600" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <line x1="17" y1="10" x2="3" y2="10"></line>
                                <line x1="21" y1="6" x2="3" y2="6"></line>
                                <line x1="21" y1="14" x2="3" y2="14"></line>
                                <line x1="17" y1="18" x2="3" y2="18"></line>
                            </svg>
                            Book Description
                        </h2>
                        <div
                            class="p-6 transition-all duration-300 border border-gray-200 shadow-inner bg-gray-50 rounded-xl hover:shadow-md hover:border-blue-200">
                            <p class="text-lg leading-relaxed text-gray-700">{{ $book->description }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if (!empty($recommendations))
        <div class="p-8 border-t border-gray-100">
            <h2 class="mb-6 text-2xl font-bold text-gray-800">Rekomendasi Buku Serupa</h2>
            <div class="grid grid-cols-2 gap-6 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($recommendations as $rec)
                <a href="{{ route('book.show', $rec['slug']) }}" class="group">
                    <div class="overflow-hidden bg-gray-100 shadow rounded-xl aspect-[2/3]">
                        @if (!empty($rec['image']) && str_starts_with($rec['image'], 'http'))
                        <img src="{{ $rec['image'] }}" alt="{{ $rec['title'] }}" loading="lazy"
                            class="object-cover w-full h-full transition-transform duration-500 group-hover:scale-105">
                        @elseif (!empty($rec['image']))
                        <img src="{{ asset('storage/book-images/' . $rec['image']) }}" alt="{{ $rec['title'] }}" loading="lazy"
                            class="object-cover w-full h-full transition-transform duration-500 group-hover:scale-105">
                        @else
                        <div class="flex items-center justify-center w-full h-full text-sm text-purple-800 bg-[#F6BCBA]">No Cover</div>
                        @endif
                    </div>
                    <p class="mt-2 text-sm font-semibold text-gray-800 line-clamp-2">{{ $rec['title'] }}</p>
                    <p class="text-xs text-gray-500 line-clamp-1">{{ $rec['author'] }}</p>
                </a>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</section>
@endsection
