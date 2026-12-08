@extends('layouts.site')
@section('title', 'Favorit')
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="container-page py-10">
        <p class="eyebrow">Perpustakaanku</p>
        <h1 class="mt-1 font-serif text-3xl font-semibold tracking-tight">Favorit</h1>
        @include('member._nav')
        <div class="mt-8">
            @if ($books->isEmpty())
                <x-empty-state title="Belum ada favorit" icon="heart">Tekan ikon hati di halaman buku untuk menyimpannya di sini.</x-empty-state>
            @else
                <div class="grid grid-cols-2 gap-x-5 gap-y-9 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach ($books as $book)<x-book-card :book="$book" />@endforeach
                </div>
                <div class="mt-10">{{ $books->links() }}</div>
            @endif
        </div>
    </div>
@endsection
