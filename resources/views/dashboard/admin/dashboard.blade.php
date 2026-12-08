@extends('layout.app')

@section('title', 'Dashboard')

@section('content')

<main class="min-h-screen p-6 text-white bg-gradient-to-br from-gray-900 to-gray-800 animate-gradient">
    <div class="container p-4 mx-auto md:p-6 lg:p-8">

        <!-- Header -->
        <div class="mb-8">
            <h1 class="mb-2 text-4xl font-bold animate-fade-in">Welcome to the Dashboard, ADMIN</h1>
            <div class="flex flex-wrap gap-4 mt-4">
                <a href="{{ route('book.index') }}"
                    class="flex items-center px-6 py-3 space-x-2 transition duration-300 rounded-lg bg-white/10 backdrop-blur-md hover:bg-white/20 hover:shadow-lg animate-fade-in-up">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span>Book List</span>
                </a>
                <a href="{{ route('dashboard.borrow-list') }}"
                    class="flex items-center px-6 py-3 space-x-2 transition duration-300 rounded-lg bg-white/10 backdrop-blur-md hover:bg-white/20 hover:shadow-lg animate-fade-in-up">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span>Borrow List</span>
                </a>
            </div>
        </div>

        <!-- Statistik dari Python service -->
        @if ($stats)
        <div class="grid grid-cols-2 gap-4 mb-8 md:grid-cols-4">
            @foreach ([
                ['Total Buku', $stats['books']['total']],
                ['Tersedia', $stats['books']['available']],
                ['Sedang Dipinjam', $stats['borrows']['borrowed']],
                ['Terlambat', $stats['borrows']['overdue']],
            ] as [$label, $value])
            <div class="p-5 rounded-lg shadow-lg bg-white/10 backdrop-blur-md">
                <p class="text-sm text-white/70">{{ $label }}</p>
                <p class="mt-1 text-3xl font-bold">{{ $value }}</p>
            </div>
            @endforeach
        </div>
        @if (!empty($stats['popular_books']))
        <div class="p-6 mb-8 rounded-lg shadow-lg bg-white/10 backdrop-blur-md">
            <h2 class="mb-4 text-2xl font-semibold">Buku Terpopuler</h2>
            <ol class="space-y-2 list-decimal list-inside text-white/90">
                @foreach ($stats['popular_books'] as $popular)
                <li>{{ $popular['title'] }} <span class="text-white/60">({{ $popular['borrows'] }}x dipinjam)</span></li>
                @endforeach
            </ol>
        </div>
        @endif
        @endif

        <!-- Table Request Borrow -->
        <div class="overflow-hidden rounded-lg shadow-lg bg-white/10 backdrop-blur-md animate-fade-in-up">
            <div class="p-6">
                <h2 class="mb-4 text-2xl font-semibold">Pending Borrow Requests</h2>
                <table class="min-w-full">
                    <thead class="bg-white/10">
                        <tr>
                            <th class="px-6 py-4 text-sm font-medium tracking-wider text-left uppercase text-white/80">
                                No
                            </th>
                            <th class="px-6 py-4 text-sm font-medium tracking-wider text-left uppercase text-white/80">
                                User
                            </th>
                            <th class="px-6 py-4 text-sm font-medium tracking-wider text-left uppercase text-white/80">
                                Book
                                Title
                            </th>
                            <th class="px-6 py-4 text-sm font-medium tracking-wider text-left uppercase text-white/80">
                                Borrow
                                Date</th>
                            <th class="px-6 py-4 text-sm font-medium tracking-wider text-left uppercase text-white/80">
                                Return
                                Date</th>
                            <th class="px-6 py-4 text-sm font-medium tracking-wider text-left uppercase text-white/80">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        @if ($pendingBorrow->count() === 0)
                        <tr>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-white/90" colspan="6">No data available
                            </td>
                        </tr>
                        @endif
                        @foreach ($pendingBorrow as $pending)
                        <tr class="transition-all hover:bg-white/20 animate-fade-in">
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-white/90">{{ $loop->index + 1 }}</td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-white/90">{{ $pending->user->name }}
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-white/90">{{ $pending->book->title }}
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-white/90">{{
                                $pending->created_at->format('l, j F Y H:i') }}</td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-white/90">{{ $pending->returned_at?->format('l, j F Y') ?? '-' }}
                            </td>
                            <td class="px-6 py-4 space-x-2 text-sm font-medium whitespace-nowrap">

                                <form action="{{ route('borrow.accept') }}" method="POST" class="inline-block">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="id" value="{{ $pending->id }}">
                                    <button type="submit"
                                        class="px-4 py-2 text-white transition-all duration-300 bg-green-500 rounded-md hover:bg-green-600 hover:shadow-lg">Accept</button>
                                </form>
                                <form action="{{ route('borrow.decline') }}" method="POST" class="inline-block">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="id" value="{{ $pending->id }}">
                                    <button type="submit"
                                        class="px-4 py-2 text-white transition-all duration-300 bg-red-500 rounded-md hover:bg-red-600 hover:shadow-lg">Reject</button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
</main>

@endsection

@section('js')
@if (session('success'))
<script>
    Toastify({
        text: @json(session('success')),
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
        text: @json($error),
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
