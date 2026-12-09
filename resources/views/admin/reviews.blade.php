@extends('layouts.admin')
@section('title', 'Ulasan')
@section('heading', 'Ulasan')

@section('content')
    <p class="text-sm text-ink-2">Ulasan yang disembunyikan tidak tampil di halaman buku dan tidak dihitung dalam rating.</p>

    <nav class="mt-6 flex gap-1 overflow-x-auto scrollbar-none border-b border-line text-sm" aria-label="Filter ulasan">
        @php($current = $hidden ? 'hidden' : '')
        @foreach (['' => 'Tampil', 'hidden' => 'Disembunyikan'] as $key => $label)
            <a href="{{ route('admin.reviews', array_filter(['status' => $key])) }}" @class(['-mb-px whitespace-nowrap border-b-2 px-3 py-3', 'border-forest font-medium' => $current === (string) $key, 'border-transparent text-ink-2 hover:text-ink' => $current !== (string) $key])>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($reviews->isEmpty())
        <x-empty-state class="mt-6" :title="$hidden ? 'Tidak ada ulasan yang disembunyikan' : 'Belum ada ulasan'" icon="star" />
    @else
        <ul class="mt-6 divide-y divide-line overflow-hidden rounded-xl border border-line bg-surface">
            @foreach ($reviews as $review)
                <li class="flex flex-wrap items-start gap-4 p-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                            <a href="{{ route('book.show', $review->book->slug) }}#ulasan" class="font-serif font-semibold hover:underline">{{ $review->book->title }}</a>
                            <x-stars :rating="$review->rating" size="h-3.5 w-3.5" />
                        </div>
                        <p class="mt-1 text-xs text-ink-2">{{ $review->user->name }} · {{ $review->user->email }} · {{ $review->created_at->libraryTime()->translatedFormat('d M Y, H:i T') }}</p>
                        @if ($review->body)
                            <p class="mt-2 whitespace-pre-line text-sm">{{ $review->body }}</p>
                        @endif
                    </div>
                    <form action="{{ route('admin.reviews.toggle', $review) }}" method="POST">@csrf @method('PATCH')
                        <button class="btn-secondary h-9 min-h-0 px-3 text-xs" @unless ($hidden) data-confirm="Sembunyikan ulasan ini dari pembaca?" @endunless>{{ $hidden ? 'Tampilkan lagi' : 'Sembunyikan' }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $reviews->links() }}</div>
    @endif
@endsection
