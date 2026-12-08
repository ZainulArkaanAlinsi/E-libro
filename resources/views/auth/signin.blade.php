@extends('layout.app')

@section('title')





@section('content')
    <main class="p-10 mx-auto w-full bg-gradient-to-b from-blue-50 to-white min-h-screen flex items-center justify-center">
        <div class="max-w-md w-full">
            <h1 class="text-4xl font-bold text-center mb-6 text-gray-800 relative">
                Sign In
                <span class="block h-1 w-20 bg-gradient-to-r from-teal-400 to-green-400 mx-auto mt-2"></span>
            </h1>

            <form action="{{ route('login') }}" method="POST"
                class="flex flex-col gap-6 max-w-full bg-white p-10 rounded-xl shadow-2xl mx-auto transition-transform duration-500 ease-in-out transform hover:shadow-xl border border-gray-100">
               
                @csrf


                <div class="relative group">
                    <label for="email"
                        class="block text-sm font-medium text-gray-700 mb-1 group-focus-within:text-teal-500 transition-colors">
                        <span class="flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            Email
                        </span>
                    </label>
                    <input type="email" name="email" id="email" required
                        class="mt-1 block w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent sm:text-sm transition duration-300 ease-in-out bg-gray-50 hover:bg-white">
                </div>

                <div class="relative group">
                    <label for="password"
                        class="block text-sm font-medium text-gray-700 mb-1 group-focus-within:text-teal-500 transition-colors">
                        <span class="flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            Password
                        </span>
                    </label>
                    <input type="password" name="password" id="password" required
                        class="mt-1 block w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent sm:text-sm transition duration-300 ease-in-out bg-gray-50 hover:bg-white">
                </div>



                <button type="submit"
                    class="bg-gradient-to-r from-teal-400 to-green-400 text-white px-6 py-4 rounded-lg shadow-lg hover:from-teal-500 hover:to-green-500 transition duration-300 ease-in-out transform hover:translate-y-1 mt-4 font-medium tracking-wide">
                    Login
                </button>

                <p class="text-center text-gray-500 text-sm mt-2">
                    Don't have an account? <a href="{{ route('sign-up-form') }}"
                        class="text-teal-500 hover:text-teal-700 font-medium">Sign Up </a>
                </p>
            </form>
        </div>
    </main>
@endsection



@section('js')
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <script>
                Toastify({
                    text: @json($error),
                    duration: 3000,
                    close: true,
                    gravity: "top",
                    position: "right",
                    stopOnFocus: true,
                    style: {
                        background: "#46DFB1",
                        color: "#fff",
                        fontSize: "16px",
                        padding: "10px",
                        borderRadius: "10px",

                    },
                    onClick: function() {}
                }).showToast();
            </script>
        @endforeach
    @endif
@endsection
