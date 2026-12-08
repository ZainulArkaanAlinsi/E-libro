@extends('layouts.site')
@section('title', 'Pembayaran denda '.$payment->reference)
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="container-page max-w-2xl py-10">
        <a href="{{ route('member.borrows') }}" class="inline-flex items-center gap-1 text-sm text-ink-2 hover:text-ink">
            <x-icon name="arrow-left" class="h-4 w-4" /> Pinjaman saya
        </a>
        <p class="eyebrow mt-6">Pembayaran denda</p>
        <h1 class="mt-1 font-mono text-2xl font-semibold tracking-tight">{{ $payment->reference }}</h1>

        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="note">
            <strong>Mode demo.</strong> Gateway pembayaran masih simulasi: tidak ada uang yang ditarik dan nomor di bawah bukan rekening sungguhan. Status denda di akunmu tetap diperbarui seperti pembayaran asli.
        </div>

        <div class="mt-6 rounded-xl border border-line bg-surface p-6">
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-ink-2">Status</dt>
                    <dd class="mt-1 font-medium">
                        @switch($payment->status)
                            @case('paid') <span class="text-forest">Lunas · {{ $payment->paid_at->libraryTime()->translatedFormat('d M Y, H:i T') }}</span> @break
                            @case('cancelled') <span class="text-ink-2">Dibatalkan</span> @break
                            @default <span class="text-amber-800">Menunggu pembayaran</span>
                        @endswitch
                    </dd>
                </div>
                <div>
                    <dt class="text-ink-2">Total</dt>
                    <dd class="mt-1 text-2xl font-semibold"><x-rupiah :amount="$payment->amount" /></dd>
                </div>
                <div>
                    <dt class="text-ink-2">Metode</dt>
                    <dd class="mt-1 font-medium">{{ $payment->methodLabel() }}</dd>
                </div>
                @if ($payment->isPending() && $payment->method === 'va')
                    <div>
                        <dt class="text-ink-2">Nomor virtual account (demo)</dt>
                        <dd class="mt-1 font-mono text-lg font-semibold tracking-wider">{{ $payment->demoVaNumber() }}</dd>
                    </div>
                @endif
            </dl>

            @if ($payment->isPending() && $payment->method === 'qris')
                <div class="mt-6 flex flex-col items-center gap-2 rounded-lg border border-dashed border-line p-6 text-center text-sm text-ink-2">
                    <div class="grid h-40 w-40 place-items-center rounded-lg bg-surface-2 font-mono text-xs">QR DEMO</div>
                    Di aplikasi asli kode QR dari gateway muncul di sini.
                </div>
            @endif

            @php($items = $payment->isPending() ? $unsettled : $payment->borrows)
            @if ($items->isNotEmpty())
                <h2 class="mt-8 text-sm font-semibold">Rincian</h2>
                <ul class="mt-2 divide-y divide-line text-sm">
                    @foreach ($items as $borrow)
                        <li class="flex items-center justify-between gap-4 py-2">
                            <span class="line-clamp-1">{{ $borrow->book->title }} <span class="text-ink-2">· {{ $borrow->status === 'lost' ? 'hilang' : 'terlambat '.$borrow->overdueDays().' hari' }}</span></span>
                            <x-rupiah :amount="$borrow->fine_amount" class="shrink-0 font-medium" />
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($payment->isPending())
                <div class="mt-8 flex flex-wrap gap-3">
                    <form action="{{ route('fine-payment.pay', $payment) }}" method="POST">@csrf
                        <button class="btn-primary">Simulasikan pembayaran berhasil</button>
                    </form>
                    <form action="{{ route('fine-payment.cancel', $payment) }}" method="POST">@csrf
                        <button class="btn-secondary" data-confirm="Batalkan tagihan ini?">Batalkan</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection
