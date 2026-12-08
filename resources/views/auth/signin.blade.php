@extends('auth._layout')
@section('title', 'Masuk')
@section('heading', 'Masuk ke E-Libro')
@section('subheading', 'Selamat datang kembali.')
@section('form')
    <form action="{{ route('login') }}" method="POST" class="space-y-4" novalidate>
        @csrf
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required class="input" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p id="email-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="label">Kata sandi</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required class="input" @error('password') aria-invalid="true" @enderror>
            @error('password')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <button class="btn-primary w-full">Masuk</button>
    </form>
    <p class="mt-6 text-center text-sm text-ink-2">Belum punya akun? <a href="{{ route('sign-up-form') }}" class="font-medium text-forest hover:underline">Daftar anggota</a></p>
@endsection
