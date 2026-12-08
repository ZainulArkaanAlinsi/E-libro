@extends('public.pages._layout')
@section('title', 'Tentang')
@section('description', 'Tentang E-Libro: perpustakaan digital untuk menemukan buku, membaca karya public domain secara gratis, dan meminjam buku fisik.')
@section('heading', 'Tentang E-Libro')
@section('body')
    <p>E-Libro adalah perpustakaan digital yang menggabungkan katalog buku fisik dengan bacaan online. Siapa pun boleh menjelajahi katalog tanpa membuat akun.</p>
    <h2>Yang bisa kamu lakukan</h2>
    <ul>
        <li>Mencari buku berdasarkan judul, penulis, ISBN, atau kategori.</li>
        <li>Membaca karya public domain secara gratis langsung di browser.</li>
        <li>Mendaftar sebagai anggota untuk meminjam buku fisik dan menyimpan favorit.</li>
    </ul>
    <h2>Sumber data</h2>
    <p>Metadata katalog berasal dari <a href="https://openlibrary.org" rel="noopener">Open Library</a>. Bacaan online hanya tersedia untuk buku yang status public domain-nya terkonfirmasi di <a href="https://archive.org" rel="noopener">Internet Archive</a>.</p>
    <p class="rounded-xl border border-dashed border-accent bg-accent-50 p-4 text-sm">[Diisi pemilik: profil lembaga, alamat fisik perpustakaan, dan jam layanan.]</p>
@endsection
