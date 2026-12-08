@php
    // Isi section inline sudah di-escape Blade; decode dulu supaya tidak double-escape saat dicetak.
    $section = fn (string $name) => html_entity_decode(trim($__env->yieldContent($name)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $pageTitle = $section('title');
    $fullTitle = $pageTitle ? $pageTitle.' | '.config('app.name', 'E-Libro') : config('app.name', 'E-Libro').' — Perpustakaan Digital & Peminjaman Buku';
    $description = $section('description') ?: 'Jelajahi katalog E-Libro: cari buku, baca karya public domain gratis secara online, dan pinjam buku fisik sebagai anggota.';
    $canonical = $section('canonical') ?: url()->current();
    $robots = $section('robots') ?: 'index,follow';
    $ogImage = $section('og_image') ?: asset('icon.svg');
@endphp
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $description }}">
<meta name="robots" content="{{ $robots }}">
<link rel="canonical" href="{{ $canonical }}">
<meta property="og:site_name" content="{{ config('app.name', 'E-Libro') }}">
<meta property="og:locale" content="id_ID">
<meta property="og:type" content="@yield('og_type', 'website')">
<meta property="og:title" content="{{ $pageTitle ?: $fullTitle }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta name="twitter:card" content="summary">
<meta name="theme-color" content="#34483B">
<link rel="icon" href="{{ asset('icon.svg') }}" type="image/svg+xml">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
<link rel="stylesheet" href="https://fonts.bunny.net/css?family=inter:400,500,600|literata:500,600,700&display=swap">
@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('head')
