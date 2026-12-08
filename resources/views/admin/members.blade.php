@extends('layouts.admin')
@section('title', 'Anggota')
@section('heading', 'Anggota')

@section('content')
    <form action="{{ route('admin.members') }}" method="GET" role="search" class="flex max-w-md gap-2">
        <label for="q" class="sr-only">Cari anggota</label>
        <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Nama atau email" class="input">
        <button class="btn-secondary">Cari</button>
    </form>
    @if ($members->isEmpty())
        <x-empty-state class="mt-6" title="Belum ada anggota" icon="users" />
    @else
        <div class="card mt-6 overflow-x-auto">
            <table class="w-full min-w-[600px] text-left text-sm">
                <thead class="border-b border-line bg-surface-2 text-xs uppercase tracking-wider text-ink-2">
                    <tr><th class="px-4 py-3 font-medium">Nama</th><th class="px-4 py-3 font-medium">Email</th><th class="px-4 py-3 font-medium">Bergabung</th><th class="px-4 py-3 text-right font-medium">Pinjaman aktif / total</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($members as $member)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $member->name }}</td>
                            <td class="px-4 py-3 text-ink-2">{{ $member->email }}</td>
                            <td class="px-4 py-3 tabular-nums text-ink-2">{{ $member->created_at?->libraryTime()->translatedFormat('d M Y') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $member->active_borrows_count }} / {{ $member->borrows_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $members->links() }}</div>
    @endif
@endsection
