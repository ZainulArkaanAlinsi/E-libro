@extends('auth._layout')
@section('title', 'Daftar anggota')
@section('heading', 'Daftar anggota')
@section('subheading', 'Gratis. Pinjam buku fisik dan simpan favoritmu.')
@section('form')
    <form action="{{ route('register') }}" method="POST" class="space-y-4" novalidate>
        @csrf
        @foreach ([
            ['name', 'Nama lengkap', 'text', 'name'],
            ['email', 'Email', 'email', 'email'],
            ['password', 'Kata sandi (min. 6 karakter)', 'password', 'new-password'],
            ['password_confirmation', 'Ulangi kata sandi', 'password', 'new-password'],
        ] as [$field, $label, $type, $auto])
            <div>
                <label for="{{ $field }}" class="label">{{ $label }}</label>
                <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $auto }}" required class="input"
                       @if ($type !== 'password') value="{{ old($field) }}" @endif
                       @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                @error($field)<p id="{{ $field }}-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <button class="btn-primary w-full">Buat akun</button>
        <p class="text-xs text-ink-2">Dengan mendaftar kamu menyetujui <a href="{{ route('page', 'terms') }}" class="underline">syarat layanan</a> dan <a href="{{ route('page', 'privacy') }}" class="underline">kebijakan privasi</a>.</p>
    </form>
    <p class="mt-6 text-center text-sm text-ink-2">Sudah punya akun? <a href="{{ route('sign-in-form') }}" class="font-medium text-forest hover:underline">Masuk</a></p>
@endsection
