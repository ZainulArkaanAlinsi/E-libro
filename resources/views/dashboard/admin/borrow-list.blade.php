@extends('layout.app')

@section('content')
<main class="min-h-screen p-6 text-white bg-gradient-to-br from-gray-800 to-gray-900">
    <div class="overflow-hidden rounded-xl shadow-sm bg-white/10 backdrop-blur-md animate-fade-in-up">
        <div class="p-6 overflow-y-auto">
            <h2 class="mb-6 text-3xl font-bold text-white/90">Borrow Requests</h2>
            <table class="min-w-full divide-y divide-white/10">
                <thead class="bg-white/10">
                    <tr>
                        <th class="px-6 py-4 text-sm font-medium tracking-wider text-left uppercase text-white/80">No
                        </th>
                        <th class="px-6 py-4 text-sm font-medium tracking-wider text-left uppercase text-white/80">User
                            Name</th>
                        <th class="px-6 py-4 text-sm font-medium tracking-wider text-left uppercase text-white/80">Book
                            Title</th>
                        <th class="px-6 py-4 text-sm font-medium tracking-wider text-left uppercase text-white/80">
                            Status</th>
                        <th class="px-6 py-4 text-sm font-medium tracking-wider text-left uppercase text-white/80">
                            Request Date</th>
                        <th class="px-6 py-4 text-sm font-medium tracking-wider text-left uppercase text-white/80">
                            Return Date</th>
                        <th class="px-6 py-4 text-sm font-medium tracking-wider text-left uppercase text-white/80">
                            Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10">
                    @if ($borrows->count() === 0)
                    <tr>
                        <td class="px-6 py-4 text-sm whitespace-nowrap text-white/90 text-center" colspan="7">No data
                            available</td>
                    </tr>
                    @else
                    @foreach ($borrows as $borrow)
                    <tr class="transition-all hover:bg-white/10 animate-fade-in">
                        <td class="px-6 py-4 text-sm whitespace-nowrap text-white/90">{{ $borrows->firstItem() + $loop->index }}</td>
                        <td class="px-6 py-4 text-sm whitespace-nowrap text-white/90">{{ $borrow->user->name }}</td>
                        <td class="px-6 py-4 text-sm whitespace-nowrap text-white/90">{{ $borrow->book->title }}</td>
                        <td class="px-6 py-4 text-sm whitespace-nowrap text-white/90">
                            @if ($borrow->status === 'pending')
                            <span
                                class="px-2 py-1 text-xs font-semibold text-white bg-gray-500 rounded-md">Pending</span>
                            @elseif ($borrow->status === 'borrowed' && $borrow->returned_at && $borrow->returned_at->isFuture())
                            <span
                                class="px-2 py-1 text-xs font-semibold text-white bg-yellow-500 rounded-md">Borrowing</span>
                            @elseif ($borrow->status === 'borrowed' && $borrow->returned_at?->isPast())
                            <span
                                class="px-2 py-1 text-xs font-semibold text-white bg-red-500 rounded-md">Overdue</span>
                            @elseif ($borrow->status === 'returned')
                            <span
                                class="px-2 py-1 text-xs font-semibold text-white bg-green-500 rounded-md">Returned</span>
                            @elseif ($borrow->status === 'lost')
                            <span class="px-2 py-1 text-xs font-semibold text-white bg-red-500 rounded-md">Lost</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm whitespace-nowrap text-white/90">{{ $borrow->created_at->format('l,
                            j F Y H:i') }}</td>
                        <td class="px-6 py-4 text-sm whitespace-nowrap text-white/90">{{
                            $borrow->returned_at?->format('l, j F Y H:i') ?? '-' }}</td>
                        <td class="px-6 py-4 space-x-2 text-sm font-medium whitespace-nowrap">
                            <a href="{{ route('book.show', $borrow->book->slug) }}"
                                class="px-4 py-2 text-white transition-all duration-300 bg-blue-500 rounded-lg hover:bg-blue-600 hover:shadow-lg">Details</a>
                            @if ($borrow->status === 'borrowed')
                            <form action="{{ route('borrow.return') }}" method="POST" class="inline-block">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="id" value="{{ $borrow->id }}">
                                <button type="submit"
                                    class="px-4 py-2 text-white transition-all duration-300 bg-green-500 rounded-lg hover:bg-green-600 hover:shadow-lg">Return</button>
                            </form>
                            <form action="{{ route('borrow.lost') }}" method="POST" class="inline-block">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="id" value="{{ $borrow->id }}">
                                <button type="submit"
                                    class="px-4 py-2 text-white transition-all duration-300 bg-red-500 rounded-lg hover:bg-red-600 hover:shadow-lg">Lost</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                    @endif
                </tbody>
            </table>
            <div class="mt-6">{{ $borrows->links() }}</div>
        </div>
    </div>
</main>
@endsection
