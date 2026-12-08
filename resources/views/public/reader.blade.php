<!DOCTYPE html>
<html lang="id">
<head>
    @section('title', 'Baca: '.$book->title)
    @section('description', 'Baca '.$book->title.' karya '.$book->author.' secara online gratis (public domain).')
    @section('canonical', route('book.show', $book->slug))
    @section('robots', 'noindex,follow')
    @include('layouts.head')
</head>
<body class="flex h-[100dvh] flex-col bg-night text-night-text">
    <header class="flex h-14 shrink-0 items-center gap-3 border-b border-night-3 bg-night-2/90 px-3 backdrop-blur sm:px-5">
        <a href="{{ route('book.show', $book->slug) }}" class="flex h-10 items-center gap-2 rounded-lg px-2 text-sm text-night-muted hover:bg-night-3 hover:text-white">
            <x-icon name="arrow-left" class="h-4 w-4" /><span class="hidden sm:inline">Kembali</span>
        </a>
        <div class="min-w-0 flex-1">
            <h1 class="truncate font-serif text-sm font-semibold sm:text-base">{{ $book->title }}</h1>
            <p class="truncate text-xs text-night-muted">{{ $book->author }} · Public domain</p>
        </div>
        <button type="button" data-fullscreen class="flex h-10 w-10 items-center justify-center rounded-lg text-night-muted hover:bg-night-3 hover:text-white" aria-label="Layar penuh">
            <x-icon name="expand" class="h-4 w-4" />
        </button>
        <a href="{{ $book->sourceUrl() }}" target="_blank" rel="noopener" class="hidden h-10 items-center gap-2 rounded-lg px-3 text-sm text-night-muted hover:bg-night-3 hover:text-white sm:flex">
            Internet Archive <x-icon name="external" class="h-4 w-4" />
        </a>
    </header>
    <main id="main" class="relative flex-1">
        <iframe id="reader-frame" src="{{ $book->readerEmbedUrl() }}" title="Pembaca buku {{ $book->title }}"
                class="absolute inset-0 h-full w-full border-0 bg-night" allow="fullscreen" allowfullscreen
                sandbox="allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-forms"
                referrerpolicy="no-referrer-when-downgrade"></iframe>
    </main>
    <p class="shrink-0 bg-night-2 px-4 py-2 text-center text-[11px] text-night-muted">
        Salinan digital disediakan Internet Archive. Navigasi halaman, zoom, dan mode baca ada di toolbar pembaca.
    </p>
</body>
</html>
