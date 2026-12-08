@props(['title', 'icon' => 'book'])
<div {{ $attributes->merge(['class' => 'card flex flex-col items-center px-6 py-14 text-center']) }}>
    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-surface-2 text-ink-2"><x-icon :name="$icon" /></span>
    <h3 class="mt-4 font-serif text-lg font-semibold">{{ $title }}</h3>
    @if (trim($slot))<div class="mt-1 max-w-md text-sm text-ink-2">{{ $slot }}</div>@endif
</div>
