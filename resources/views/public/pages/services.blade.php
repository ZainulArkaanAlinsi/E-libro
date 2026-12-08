@extends('public.pages._layout')
@section('title', 'Layanan')
@section('description', 'Layanan E-Libro: katalog terbuka, baca online gratis untuk karya public domain, peminjaman buku fisik 7 hari, dan daftar favorit anggota.')
@section('heading', 'Layanan perpustakaan')
@section('body')
    <h2>Katalog terbuka</h2>
    <p>Seluruh katalog bisa dijelajahi tanpa login: deskripsi, penulis, tahun terbit, kategori, dan status ketersediaan.</p>
    <h2>Baca online gratis</h2>
    <p>Buku berlabel <strong>Baca gratis</strong> adalah karya public domain. Buka halaman buku lalu pilih “Baca online gratis”. Tidak perlu akun.</p>
    <h2>Peminjaman buku fisik</h2>
    <ul>
        <li>Daftar sebagai anggota (gratis), lalu ajukan pinjaman dari halaman buku.</li>
        <li>Pustakawan menyetujui permintaan; masa pinjam 7 hari.</li>
        <li>Pantau status dan tenggat di menu <em>Pinjaman</em>.</li>
    </ul>
    <h2>Favorit</h2>
    <p>Anggota bisa menyimpan buku ke daftar favorit untuk dibaca atau dipinjam nanti.</p>
    <p><a href="{{ route('sign-up-form') }}">Daftar anggota sekarang</a> · <a href="{{ route('page', 'policies') }}">Aturan peminjaman</a></p>
@endsection
