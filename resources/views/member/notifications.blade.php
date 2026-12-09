@extends('layouts.site')
@section('title', 'Notifikasi')
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="container-page py-10">
        <p class="eyebrow">Perpustakaanku</p>
        <div class="mt-1 flex flex-wrap items-end justify-between gap-3">
            <h1 class="font-serif text-3xl font-semibold tracking-tight">Notifikasi</h1>
            @if (auth()->user()->unreadNotifications()->exists())
                <form action="{{ route('notifications.read-all') }}" method="POST">@csrf
                    <button class="btn-secondary h-9 min-h-0 px-3 text-sm">Tandai semua dibaca</button>
                </form>
            @endif
        </div>
        @include('member._nav')

        @if ($notifications->isEmpty())
            <x-empty-state class="mt-8" title="Belum ada notifikasi" icon="bell" />
        @else
            <ul class="mt-8 divide-y divide-line overflow-hidden rounded-xl border border-line bg-surface">
                @foreach ($notifications as $notification)
                    <li>
                        <a href="{{ route('notifications.open', $notification->id) }}" @class(['flex gap-3 p-4 transition-colors hover:bg-surface-2', 'bg-forest-50/60' => ! $notification->read_at])>
                            <span @class(['mt-1.5 h-2 w-2 shrink-0 rounded-full', 'bg-forest' => ! $notification->read_at, 'bg-transparent' => $notification->read_at]) aria-hidden="true"></span>
                            <span class="min-w-0 flex-1">
                                <span @class(['block', 'font-semibold' => ! $notification->read_at, 'font-medium' => $notification->read_at])>
                                    {{ $notification->data['title'] ?? 'Pemberitahuan' }}
                                    @unless ($notification->read_at)<span class="sr-only">(belum dibaca)</span>@endunless
                                </span>
                                <span class="mt-0.5 block text-sm text-ink-2">{{ $notification->data['body'] ?? '' }}</span>
                                <span class="mt-1 block text-xs text-ink-3">{{ $notification->created_at->diffForHumans() }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $notifications->links() }}</div>
        @endif
    </div>
@endsection
