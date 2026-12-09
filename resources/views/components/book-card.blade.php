@props(['book'])
<article class="group relative flex flex-col">
    <x-cover :book="$book" class="transition-transform duration-300 group-hover:-translate-y-1" />
    <div class="mt-3 flex flex-1 flex-col">
        <h3 class="font-serif text-[15px] font-semibold leading-snug text-ink line-clamp-2">
            <a href="{{ route('book.show', $book->slug) }}" class="after:absolute after:inset-0 focus:outline-none">{{ $book->title }}</a>
        </h3>
        <p class="mt-1 text-sm text-ink-2 line-clamp-1">{{ $book->author }}</p>
        @if ($book->rating_count)
            <p class="mt-1 flex items-center gap-1 text-xs text-ink-2">
                <x-icon name="star" class="h-3.5 w-3.5 fill-accent text-accent" />
                <span class="font-medium text-ink">{{ number_format($book->rating_avg, 1, ',', '') }}</span>
                <span>({{ $book->rating_count }})</span>
                <span class="sr-only">rating dari {{ $book->rating_count }} ulasan</span>
            </p>
        @endif
        <div class="mt-2"><x-access-badge :book="$book" /></div>
    </div>
</article>
