@extends('public.pages._layout')
@section('title', 'Kebijakan privasi')
@section('description', 'Data apa saja yang disimpan E-Libro dan bagaimana data tersebut digunakan.')
@section('heading', 'Kebijakan privasi')
@section('body')
    <h2>Data yang kami simpan</h2>
    <ul>
        <li>Akun anggota: nama, email, dan kata sandi yang di-hash.</li>
        <li>Riwayat peminjaman, daftar favorit, dan buku yang terakhir kamu buka.</li>
        <li>Cookie sesi untuk menjaga kamu tetap masuk.</li>
    </ul>
    <p>Pengunjung tanpa akun tidak dilacak. Halaman akun, pinjaman, dan favorit tidak diindeks mesin pencari.</p>
    <h2>Pihak ketiga</h2>
    <p>Sampul buku dimuat dari Open Library, dan pembaca online dimuat dari Internet Archive. Kebijakan privasi masing-masing berlaku saat konten mereka dimuat.</p>
    <p class="rounded-xl border border-dashed border-accent bg-accent-50 p-4 text-sm">[Diisi pemilik: identitas pengelola data, masa simpan data, dan cara meminta penghapusan akun.]</p>
@endsection
