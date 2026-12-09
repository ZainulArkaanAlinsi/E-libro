@props(['rating' => 0, 'size' => 'h-4 w-4'])
@php($filled = (int) round((float) $rating))
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-0.5']) }} role="img" aria-label="Rating {{ number_format((float) $rating, 1, ',', '') }} dari 5">
    @for ($i = 1; $i <= 5; $i++)
        <x-icon name="star" @class([$size, 'fill-accent text-accent' => $i <= $filled, 'text-ink-3' => $i > $filled]) />
    @endfor
</span>
