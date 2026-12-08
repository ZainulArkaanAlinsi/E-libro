@extends('layouts.site')

@section('content')
    <div class="container-page max-w-3xl py-14">
        <p class="eyebrow">@yield('eyebrow', 'E-Libro')</p>
        <h1 class="mt-2 font-serif text-4xl font-semibold tracking-tight">@yield('heading')</h1>
        <div class="mt-8 space-y-5 text-[17px] leading-relaxed text-ink [&_h2]:mt-10 [&_h2]:font-serif [&_h2]:text-2xl [&_h2]:font-semibold [&_li]:ml-5 [&_li]:list-disc [&_ul]:space-y-2 [&_a]:text-forest [&_a]:underline">
            @yield('body')
        </div>
    </div>
@endsection
