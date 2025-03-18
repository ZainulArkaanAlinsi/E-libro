@extends('layout.app')

@section('title')
Borrow Book | {{ $book->title }}
@endsection

@section('content')
<!-- Add required Tailwind directives -->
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
    <!-- Elegant gradient background -->
    <div class="absolute top-0 left-0 w-full h-64 bg-gradient-to-b from-primary/20 to-transparent -z-10"></div>

    <!-- Hero section with back button -->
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

        <div class="items-center hidden gap-3 md:flex">
            <button
                class="flex items-center gap-2 px-4 py-2 text-gray-800 transition-all duration-300 rounded-full shadow-md group bg-white/90 backdrop-blur-sm hover:bg-primary hover:text-white">
                <svg xmlns="http://www.w3.org/2000/svg"
                    class="w-5 h-5 transition-all duration-300 group-hover:-translate-y-1" viewBox="0 0 24 24"
                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8" />
                    <polyline points="16 6 12 2 8 6" />
                    <line x1="12" y1="2" x2="12" y2="15" />
                </svg>
                <span>Download Info</span>
            </button>

            <button
                class="flex items-center gap-2 px-4 py-2 text-gray-800 transition-all duration-300 rounded-full shadow-md group bg-white/90 backdrop-blur-sm hover:bg-primary hover:text-white">
                <svg xmlns="http://www.w3.org/2000/svg"
                    class="w-5 h-5 transition-all duration-300 group-hover:rotate-12" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path
                        d="M23 3a10.9 10.9 0 0 1-3.14 1.53 4.48 4.48 0 0 0-7.86 3v1A10.66 10.66 0 0 1 3 4s-4 9 5 13a11.64 11.64 0 0 1-7 2c9 5 20 0 20-11.5a4.5 4.5 0 0 0-.08-.83A7.72 7.72 0 0 0 23 3z" />
                </svg>
                <span>Share Book</span>
            </button>
        </div>
    </div>

    <!-- Main content card with glass effect -->
    <div
        class="overflow-hidden transition-all duration-500 transform border shadow-2xl bg-white/80 backdrop-blur-lg rounded-2xl border-white/50 hover:shadow-primary/20 hover:shadow-2xl">
        <!-- Book title header with premium styling -->
        <div
            class="relative px-8 py-6 overflow-hidden border-b bg-gradient-to-r from-primary/20 via-primary/30 to-primary/20 border-primary/30 animate-shine">
            <h1
                class="text-3xl font-bold tracking-tight text-gray-800 transition-all duration-500 transform translate-y-0 opacity-100 md:text-4xl lg:text-5xl">
                {{ $book->title }}
            </h1>
            <p
                class="mt-2 italic text-gray-600 transition-all duration-500 delay-100 transform translate-y-0 opacity-100">
                A literary masterpiece by {{ $book->author }}
            </p>
        </div>

        <div class="p-8">
            <!-- Book content grid with improved spacing -->
            <div class="grid grid-cols-1 gap-12 lg:grid-cols-7">
                <!-- Book image column with premium effects -->
                <div
                    class="flex justify-center transition-all duration-700 transform translate-y-0 opacity-100 lg:col-span-3">
                    <div class="relative group">
                        <!-- Book cover with shadow effects -->
                        <div
                            class="relative overflow-hidden transition-all duration-500 transform shadow-2xl rounded-2xl group-hover:scale-105 animate-float">
                            <img src={{ asset('storage/book-images/' . $book->image) }} alt="{{ $book->title }}"
                            class="object-cover w-full h-auto transition-transform duration-700 rounded-2xl group-hover:scale-110">

                            <!-- Overlay gradient on hover -->
                            <div
                                class="absolute inset-0 transition-opacity duration-500 opacity-0 bg-gradient-to-t from-black/60 via-transparent to-transparent group-hover:opacity-100">
                            </div>
                        </div>

                        <!-- Page count badge -->
                        <div
                            class="absolute flex items-center gap-2 px-5 py-3 font-bold text-white transition-all duration-300 transform shadow-xl -bottom-4 -right-4 bg-[#FDB8B8] rounded-2xl rotate-2 group-hover:rotate-6">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                            </svg>
                            <span>{{ $book->page_count }} pages</span>
                        </div>

                        <!-- Published year badge -->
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

                <!-- Book details column with iconic styling -->
                <div
                    class="flex flex-col gap-8 transition-all duration-700 delay-200 transform translate-y-0 opacity-100 lg:col-span-4">
                    <!-- Author info with premium icon -->
                    <div class="flex items-center gap-5 transition-all duration-500 delay-300">
                        <div
                            class="p-4 text-white transition-all duration-300 transform shadow-lg bg-[#A4574F] rounded-xl group hover:scale-110">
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

                    <!-- Description with elegant styling -->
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

                    <!-- Action buttons with premium styling -->
                    <div
                        class="grid grid-cols-1 gap-4 mt-6 transition-all duration-700 delay-500 transform translate-y-0 opacity-100 md:grid-cols-2">
                        <button
                            class="relative flex items-center justify-center gap-3 px-6 py-4 overflow-hidden font-semibold tracking-wide text-white transition-all duration-300 shadow-lg group bg-[#D37851] hover:bg-[#8E8946] rounded-xl hover:scale-105 animate-shine">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                class="w-6 h-6 transition-all duration-300 group-hover:rotate-12" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                <polyline points="7 3 7 8 15 8"></polyline>
                            </svg>
                            <span>Borrow Count:</span>
                            <span class="text-lg font-bold">{{ $book->borrow_count }}</span>
                        </button>
                        <form action={{ route('borrow.request', $book->id ) }} method="POST" @class(['p-4
                            transition-all duration-300 border border-gray-200 shadow-inner bg-gray-50 rounded-xl
                            hover:shadow-md hover:border-blue-200', 'font-bold' => true])>
                            @csrf
                            <button type="submit"
                                class="relative flex items-center justify-center gap-3 px-6 py-4 overflow-hidden font-semibold tracking-wide text-white transition-all duration-300 shadow-lg group bg-[#D37851] hover:bg-[#8E8946] rounded-xl hover:scale-105 animate-shine">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                    class="w-6 h-6 transition-all duration-300 group-hover:rotate-12"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 2l9 9-9 9-9-9 9-9z"></path>
                                    <polyline points="12 2 12 22"></polyline>
                                </svg>
                                <span>Proceed to Borrow</span>
                            </button>
                        </form>
                    </div>

                    <!-- Additional book metadata with elegant icons -->
                    <div class="grid grid-cols-1 gap-4 mt-6 transition-all duration-500 md:grid-cols-3 delay-600">
                        <div
                            class="flex flex-col items-center justify-center p-4 transition-all duration-300 border border-gray-200 cursor-pointer group bg-gray-50 rounded-xl hover:border-blue-300 hover:bg-white hover:shadow-md">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                class="w-6 h-6 mb-2 text-blue-600 transition-all duration-300 group-hover:scale-125"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                            </svg>
                            <span class="text-sm font-medium text-gray-500">Format</span>
                            <span
                                class="font-bold text-gray-800 transition-all duration-300 group-hover:text-blue-600">{{
                                $book->format }}</span>
                        </div>
                        <div
                            class="flex flex-col items-center justify-center p-4 transition-all duration-300 border border-gray-200 cursor-pointer group bg-gray-50 rounded-xl hover:border-blue-300 hover:bg-white hover:shadow-md">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                class="w-6 h-6 mb-2 text-blue-600 transition-all duration-300 group-hover:scale-125"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"></path>
                            </svg>
                            <span class="text-sm font-medium text-gray-500">Availability</span>
                            <span
                                class="font-bold text-gray-800 transition-all duration-300 group-hover:text-blue-600">{{
                                $book->status }}</span>
                        </div>
                        <div
                            class="flex flex-col items-center justify-center p-4 transition-all duration-300 border border-gray-200 cursor-pointer group bg-gray-50 rounded-xl hover:border-blue-300 hover:bg-white hover:shadow-md">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                class="w-6 h-6 mb-2 text-blue-600 transition-all duration-300 group-hover:scale-125"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                            <span class="text-sm font-medium text-gray-500">Days to Return</span>
                            <span
                                class="font-bold text-gray-800 transition-all duration-300 group-hover:text-blue-600">7
                                Days</span>
                        </div>
                    </div>

                    <!-- Return date information -->
                    <div class="p-4 mt-4 transition-all duration-300 border border-blue-200 bg-blue-50 rounded-xl">
                        <h3 class="flex items-center gap-2 mb-2 text-lg font-semibold text-blue-700">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2">
                                </rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            Return Information
                        </h3>
                        <p class="text-blue-600">Approximate Return Date:</p>
                        <p class="text-xl font-bold text-blue-800">{{ now()->addDays(7)->format('l, j F Y h:i a') }}
                        </p>
                    </div>

                </div>

            </div>
        </div>
    </div>

    <!-- Borrowing policies section -->
    <div class="p-8 mt-4 border-t border-gray-200 bg-gray-50">
        <h2 class="flex items-center gap-3 mb-6 text-2xl font-bold text-gray-800">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-blue-600" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            Borrowing Policies
        </h2>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="p-4 bg-white border border-gray-200 rounded-xl">
                <h3 class="mb-2 text-lg font-semibold text-gray-800">Loan Duration</h3>
                <p class="text-gray-600">Books can be borrowed for up to 7 days with the possibility of renewal.
                </p>
            </div>
            <div class="p-4 bg-white border border-gray-200 rounded-xl">
                <h3 class="mb-2 text-lg font-semibold text-gray-800">Late Returns</h3>
                <p class="text-gray-600">Late returns incur a fee of $0.50 per day per book.</p>
            </div>
            <div class="p-4 bg-white border border-gray-200 rounded-xl">
                <h3 class="mb-2 text-lg font-semibold text-gray-800">Damage Policy</h3>
                <p class="text-gray-600">Please return books in the same condition as borrowed to avoid damage
                    fees.</p>
            </div>
        </div>
    </div>
    </div>



    </div>
</section>
@endsection
