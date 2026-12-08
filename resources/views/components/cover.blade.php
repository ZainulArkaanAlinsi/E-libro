@props(['book', 'eager' => false, 'sizes' => '(min-width: 1024px) 200px, 45vw'])
<div {{ $attributes->merge(['class' => 'relative aspect-[2/3] overflow-hidden rounded-md bg-surface-2 shadow-book']) }}>
    <img src="{{ $book->cover_url }}" alt="Sampul buku {{ $book->title }}"
         class="h-full w-full object-cover" width="300" height="450"
         loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async" sizes="{{ $sizes }}">
    <span class="pointer-events-none absolute inset-y-0 left-0 w-2 bg-gradient-to-r from-black/15 to-transparent"></span>
</div>
