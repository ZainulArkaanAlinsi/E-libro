@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex items-center justify-between gap-3">
        <p class="hidden text-sm text-ink-2 sm:block">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ number_format($paginator->total()) }}
        </p>
        <ul class="flex flex-wrap items-center gap-1 text-sm">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="btn-secondary h-10 min-h-0 w-10 px-0 opacity-40" aria-disabled="true" aria-label="Sebelumnya"><x-icon name="arrow-left" class="h-4 w-4" /></span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-secondary h-10 min-h-0 w-10 px-0" aria-label="Sebelumnya"><x-icon name="arrow-left" class="h-4 w-4" /></a>
                @endif
            </li>
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="px-2 text-ink-3">…</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="btn h-10 min-h-0 min-w-10 bg-forest px-3 text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="btn-ghost h-10 min-h-0 min-w-10 px-3" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-secondary h-10 min-h-0 w-10 px-0" aria-label="Berikutnya"><x-icon name="arrow-right" class="h-4 w-4" /></a>
                @else
                    <span class="btn-secondary h-10 min-h-0 w-10 px-0 opacity-40" aria-disabled="true" aria-label="Berikutnya"><x-icon name="arrow-right" class="h-4 w-4" /></span>
                @endif
            </li>
        </ul>
    </nav>
@endif
