@props(['book'])
@if ($book->isReadableOnline())
    <span {{ $attributes->merge(['class' => 'chip bg-forest-50 text-forest']) }}><x-icon name="book-open" class="h-3.5 w-3.5" />Baca gratis</span>
@elseif ($book->isAvailable())
    <span {{ $attributes->merge(['class' => 'chip bg-surface-2 text-ink-2']) }}><span class="h-1.5 w-1.5 rounded-full bg-forest"></span>Tersedia</span>
@else
    <span {{ $attributes->merge(['class' => 'chip bg-accent-50 text-[#7A6348]']) }}><span class="h-1.5 w-1.5 rounded-full bg-accent"></span>Sedang dipinjam</span>
@endif
