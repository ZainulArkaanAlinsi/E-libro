@props(['title', 'eyebrow' => null, 'href' => null, 'linkLabel' => 'Lihat semua'])
<div class="mb-6 flex items-end justify-between gap-4">
    <div>
        @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
        <h2 class="mt-1 font-serif text-2xl font-semibold tracking-tight sm:text-[28px]">{{ $title }}</h2>
    </div>
    @if ($href)
        <a href="{{ $href }}" class="btn-ghost shrink-0 px-2">{{ $linkLabel }} <x-icon name="arrow-right" class="h-4 w-4" /></a>
    @endif
</div>
