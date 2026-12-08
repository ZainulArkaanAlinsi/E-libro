@props(['amount'])
<span {{ $attributes->merge(['class' => 'tabular-nums']) }}>{{ \App\Support\Money::rupiah($amount) }}</span>