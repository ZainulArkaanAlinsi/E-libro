<div class=" flex justify-between items-center p-4 bg-[#F6BCBA] shadow-lg rounded-lg">
    <!-- Logo -->
    <div class="flex items-center">
        <a href="/" class="text-4xl font-bold text-gray-800 hover:text-gray-600 transition duration-300 flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 animate-bounce" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke="purple">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
            El Libro
        </a>
    </div>

    <!-- Navigation Links - Responsive -->
    <nav class="flex gap-6 md:gap-10 items-center">
        @auth
            <span class="hidden md:inline-block mr-2 text-lg font-semibold text-white">{{ auth()->user()->name }}</span>
            <form action="{{ route('logout') }}" method="POST" class="inline">
                @csrf
                <button type="submit"
                    class="flex items-center px-4 py-2 bg-gray-200 text-purple-800 rounded-lg hover:bg-gray-300 transition duration-300 shadow-md">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span class="hidden sm:inline">Logout</span>
                </button>
            </form>
        @else
            <a href="{{ route('sign-in-form') }}"
                class ="text-white hover:text-gray-200 transition duration-300 flex items-center rounded-lg px-3 py-2 hover:bg-white/10">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                </svg>
                <span class="hidden sm:inline">Sign In</span>
            </a>
            <a href="{{ route('sign-up-form') }}"
                class="text-purple-800 bg-gray-200 hover:bg-gray-300 transition duration-300 flex items-center rounded-lg px-3 py-2 shadow-md">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                <span class="hidden sm:inline">Sign Up</span>
            </a>
        @endauth
    </nav>
</div>
