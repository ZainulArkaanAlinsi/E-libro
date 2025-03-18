@extends('layout.app')

@section('title')
Books Management
@endsection

@section('content')
<section class="min-h-screen py-12 bg-gradient-to-r from-blue-50 via-indigo-50 to-purple-50">
    <div class="container px-4 mx-auto sm:px-6 lg:px-8 max-w-7xl">
        <!-- Back to Dashboard Button -->
        <div class="mb-8">
            <a href={{ route('dashboard.index') }}
               class="flex items-center px-4 py-2 text-white transition-all duration-300 transform bg-[#1D4052] group hover:bg-[#72A3BF] hover:translate-x-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-2 transition-transform duration-300 group-hover:-translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span class="font-medium">Back to Dashboard</span>
            </a>
        </div>

        <!-- Header with modern design and enhanced animation -->
        <div class="mb-12 text-center">
            <h1 class="mb-4 text-5xl font-extrabold tracking-tight text-transparent bg-[#E3C39D]  bg-clip-text animate__animated animate__fadeIn">
                Book Collection
            </h1>
            <p class="max-w-2xl mx-auto text-lg text-gray-600 animate__animated animate__fadeIn animate__delay-1s">Explore our curated collection of literary treasures</p>
            <div class="w-32 h-1 mx-auto mt-6 rounded-full bg-[#030F18] animate__animated animate__fadeIn animate__delay-2s"></div>
        </div>

        <!-- Search and Filter Bar -->
        <div class="p-4 mb-8 bg-white shadow-md rounded-xl animate__animated animate__fadeIn animate__delay-2s">
            <div class="flex flex-col items-center justify-between gap-4 md:flex-row">
                <div class="w-full md:w-1/2">
                    <div class="relative">
                        <input type="text" placeholder="Search books..." class="w-full py-3 pl-10 pr-4 transition-all duration-300 border-0 rounded-lg bg-gray-50 focus:bg-white focus:ring-2 focus:ring-indigo-500">
                        <svg xmlns="http://www.w3.org/2000/svg" class="absolute w-5 h-5 text-gray-400 transform -translate-y-1/2 top-1/2 left-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                </div>
                <div class="flex gap-4">
                    <select class="px-4 py-3 border-0 rounded-lg bg-gray-50 focus:ring-2 focus:ring-indigo-500">
                        <option>All Categories</option>
                        <option>Fiction</option>
                        <option>Non-Fiction</option>
                        <option>Science</option>
                        <option>History</option>
                    </select>
                    <select class="px-4 py-3 border-0 rounded-lg bg-gray-50 focus:ring-2 focus:ring-indigo-500">
                        <option>Sort By: Newest</option>
                        <option>Sort By: Oldest</option>
                        <option>Sort By: A-Z</option>
                        <option>Sort By: Z-A</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Add New Book Button with improved animation and design -->
        <div class="flex justify-center mb-10">
            <a href={{ route('book.create') }}
                class="flex items-center px-8 py-4 space-x-3 text-white transition-all duration-500 shadow-lg group bg-[#00171F] hover:bg-[#ADEBFF] rounded-xl hover:scale-105 hover:shadow-xl">
                <svg xmlns="http://www.w3.org/2000/svg"
                    class="w-6 h-6 transition-transform duration-500 group-hover:rotate-180" viewBox="0 0 20 20"
                    fill="currentColor">
                    <path fill-rule="evenodd"
                        d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z"
                        clip-rule="evenodd" />
                </svg>
                <span class="text-lg font-medium">Add New Book</span>
            </a>
        </div>

        <!-- Card Grid Layout with improved design and hover effects -->
        <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @if ($books->count() === 0)
            <div class="p-12 text-center bg-black border border-gray-100 shadow col-span-full rounded-xl">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-16 h-16 mx-auto mb-4 text-gray-300" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
                <p class="text-xl font-medium text-gray-500">No books found in the library</p>
                <p class="mt-2 text-gray-400">Add your first book to get started</p>
            </div>
            @endif

            @foreach ($books as $book)
            <div class="overflow-hidden transition-all duration-500 bg-[#FFFDF5] border shadow-lg book-card rounded-xl hover:shadow-2xl group">
                <div class="relative">
                    <!-- Book Cover Image with improved overlay -->
                    <div class="overflow-hidden aspect-[3/4]">
                        <img src={{ asset('storage/book-images/' . $book->image) }} alt="{{ $book->title }}"
                        class="object-cover w-full h-full transition-transform duration-700 transform group-hover:scale-110">
                    </div>

                    <!-- Improved Overlay with Actions -->
                    <div class="absolute inset-0 flex flex-col justify-end p-4 transition-all duration-500 opacity-0 bg-gradient-to-t from-black/80 to-transparent group-hover:opacity-100">
                        <div class="flex justify-between mb-2 space-x-2">
                            <a href="{{ route('book.show', $book->slug) }}"
                                class="flex items-center justify-center flex-1 px-4 py-2 text-white transition-colors duration-300 bg-blue-600 rounded-lg hover:bg-blue-700">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-1" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                View
                            </a>
                            <a href={{ route('book.edit', $book->slug) }}
                                class="flex items-center justify-center flex-1 px-4 py-2 text-white transition-colors duration-300 rounded-lg bg-amber-600 hover:bg-amber-700">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-1" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                                Edit
                            </a>
                        </div>
                        <form action={{ route('book.delete', $book->slug) }} method="POST" class="w-full">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="flex items-center justify-center w-full px-4 py-2 text-white transition-colors duration-300 bg-red-600 rounded-lg hover:bg-red-700">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-1" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                Delete
                            </button>
                        </form>
                    </div>

                    <!-- New: Book Status Badge -->
                    <div class="absolute top-3 right-3">
                        <span class="px-3 py-1 text-xs font-bold text-white bg-green-500 rounded-full shadow-lg">
                            Available
                        </span>
                    </div>
                </div>

                <!-- Book Details with improved design -->
                <div class="p-6">
                    <h2 class="mb-2 text-xl font-bold text-white transition-colors duration-300 line-clamp-1 hover:text-black">{{ $book->title }}</h2>
                    <p class="mb-3 text-sm text-gray-600">By <span class="font-medium text-[#895159]">{{ $book->author }}</span></p>
                    <div class="flex flex-wrap gap-2 mt-3">
                        <span class="inline-flex px-3 py-1 text-xs font-medium text-indigo-800 bg-indigo-100 rounded-full">
                            {{ $book->published_year }}
                        </span>
                        <span class="inline-flex px-3 py-1 text-xs font-medium rounded-full text-emerald-800 bg-emerald-100">
                            Fiction
                        </span>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Improved Pagination -->
        <div class="flex flex-col items-center justify-center gap-4 py-8 mt-8">
            <p class="text-gray-600">
                Showing <span class="font-medium text-indigo-700">{{ $books->firstItem() ?: 0 }}</span> to <span
                    class="font-medium text-indigo-700">{{ $books->lastItem() ?: 0 }}</span> of <span
                    class="font-medium text-indigo-700">{{ $books->total() }}</span> books
            </p>
            <div class="flex justify-center">
                {{ $books->links() }}
            </div>
        </div>
    </div>
</section>
@endsection

@section('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
@endsection

@section('js')
<script>
    // Enhanced animations for the page
    document.addEventListener('DOMContentLoaded', function() {
        // Animate each book card on page load with staggered effect
        const cards = document.querySelectorAll('.book-card');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            setTimeout(() => {
                card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, 100 + (index * 100));
        });

        // Add scroll animations
        const addScrollAnimation = () => {
            const elements = document.querySelectorAll('.book-card:not(.animated)');
            elements.forEach(el => {
                const rect = el.getBoundingClientRect();
                const isVisible = rect.top < window.innerHeight - 100;

                if (isVisible) {
                    el.classList.add('animated');
                    el.style.animation = 'fadeInUp 0.6s ease forwards';
                }
            });
        };

        // Run on scroll
        window.addEventListener('scroll', addScrollAnimation);

        // Hover effect for action buttons
        document.querySelectorAll('.book-card a, .book-card button').forEach(btn => {
            btn.addEventListener('mouseenter', function() {
                this.style.transform = 'scale(1.05)';
            });

            btn.addEventListener('mouseleave', function() {
                this.style.transform = 'scale(1)';
            });
        });
    });
</script>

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
            background: "linear-gradient(135deg, #4F46E5, #818CF8)",
            color: "#fff",
            fontSize: "16px",
            borderRadius: "10px",
            boxShadow: "0 8px 20px rgba(79, 70, 229, 0.3)",
        },
        onClick: function() {}
    }).showToast();
</script>
@endif

<style>
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Smooth scrolling */
    html {
        scroll-behavior: smooth;
    }

    /* Better pagination styling */
    .pagination {
        display: flex;
        list-style: none;
        padding: 0;
        margin: 0;
        gap: 0.25rem;
    }

    .pagination li {
        display: flex;
    }

    .pagination li > span,
    .pagination li > a {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0 0.75rem;
        border-radius: 0.5rem;
        font-weight: 500;
        transition: all 0.3s;
    }

    .pagination .active > span {
        background-color: #4F46E5;
        color: white;
    }

    .pagination a {
        color: #4F46E5;
        background-color: #EEF2FF;
    }

    .pagination a:hover {
        background-color: #C7D2FE;
    }
</style>
@endsection
