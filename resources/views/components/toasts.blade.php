<div class="pointer-events-none fixed inset-x-0 top-3 z-[60] flex flex-col items-center gap-2 px-4 sm:items-end sm:right-4 sm:left-auto" aria-live="polite">
    @foreach (['success' => 'check', 'error' => 'alert'] as $type => $icon)
        @if (session($type))
            <div data-toast role="status" class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border px-4 py-3 text-sm shadow-soft {{ $type === 'success' ? 'border-forest/20 bg-surface text-ink' : 'border-red-200 bg-red-50 text-red-900' }}">
                <x-icon :name="$icon" class="mt-0.5 h-4 w-4 shrink-0 {{ $type === 'success' ? 'text-forest' : 'text-red-700' }}" />
                <p class="flex-1">{{ session($type) }}</p>
                <button type="button" class="-m-1 p-1 text-ink-2 hover:text-ink" aria-label="Tutup notifikasi"><x-icon name="x" class="h-4 w-4" /></button>
            </div>
        @endif
    @endforeach
</div>
