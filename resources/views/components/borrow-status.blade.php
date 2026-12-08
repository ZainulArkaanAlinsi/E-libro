@props(['status'])
@php
    $map = [
        'pending' => ['Menunggu', 'bg-amber-50 text-amber-800'],
        'borrowed' => ['Dipinjam', 'bg-forest-50 text-forest'],
        'returned' => ['Dikembalikan', 'bg-surface-2 text-ink-2'],
        'lost' => ['Hilang', 'bg-red-50 text-red-800'],
        'rejected' => ['Ditolak', 'bg-red-50 text-red-800'],
    ];
    [$label, $classes] = $map[$status] ?? [ucfirst($status), 'bg-surface-2 text-ink-2'];
@endphp
<span {{ $attributes->merge(['class' => "chip $classes"]) }}>{{ $label }}</span>
