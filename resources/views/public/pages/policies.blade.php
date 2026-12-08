@extends('public.pages._layout')
@section('title', 'Aturan peminjaman & hak cipta')
@section('description', 'Aturan peminjaman buku fisik dan kebijakan konten digital E-Libro, termasuk cara kami menentukan buku yang boleh dibaca online.')
@section('heading', 'Aturan peminjaman & hak cipta')
@section('body')
    <h2>Peminjaman buku fisik</h2>
    <ul>
        <li>Peminjaman hanya untuk anggota terdaftar.</li>
        <li>Satu permintaan pinjam menahan buku sampai pustakawan menyetujui atau menolak.</li>
        <li>Masa pinjam 7 hari sejak disetujui. Lewat dari itu, status menjadi terlambat.</li>
        <li>Buku yang hilang dicatat oleh pustakawan.</li>
    </ul>
    <p class="rounded-xl border border-dashed border-accent bg-accent-50 p-4 text-sm">[Diisi pemilik: batas jumlah pinjaman, perpanjangan, dan denda bila berlaku.]</p>
    <h2>Konten digital & hak cipta</h2>
    <p>E-Libro tidak mengunggah atau membagikan salinan digital buku berhak cipta. Tombol “Baca online gratis” hanya muncul bila:</p>
    <ul>
        <li>Open Library menandai buku memiliki pindaian publik, dan</li>
        <li>metadata Internet Archive menunjukkan item tidak termasuk koleksi peminjaman terbatas dan tidak dilindungi hak cipta (atau terbit sebelum 1929).</li>
    </ul>
    <p>Hak baca diperiksa di server, bukan hanya disembunyikan di tampilan. Bila kamu menemukan kesalahan status hak cipta, hubungi kami lewat halaman <a href="{{ route('page', 'contact') }}">Kontak</a>.</p>
@endsection
