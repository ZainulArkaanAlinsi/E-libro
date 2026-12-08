@extends('layouts.site')
@section('robots', 'noindex,follow')

@section('content')
    <div class="container-page grid min-h-[calc(100vh-4rem)] items-center py-12 lg:grid-cols-2 lg:gap-16">
        <div class="hidden lg:block">
            <p class="eyebrow">E-Libro</p>
            <p class="mt-3 font-serif text-4xl font-semibold leading-tight tracking-tight">“Perpustakaan adalah tempat semua orang boleh masuk.”</p>
            <p class="mt-4 max-w-md text-ink-2">Katalog terbuka untuk semua. Akun anggota untuk meminjam buku fisik, menyimpan favorit, dan melanjutkan bacaan.</p>
        </div>
        <div class="card mx-auto w-full max-w-md p-6 shadow-soft sm:p-8">
            <h1 class="font-serif text-2xl font-semibold">@yield('heading')</h1>
            <p class="mt-1 text-sm text-ink-2">@yield('subheading')</p>
            <div class="mt-6">@yield('form')</div>
        </div>
    </div>
@endsection
