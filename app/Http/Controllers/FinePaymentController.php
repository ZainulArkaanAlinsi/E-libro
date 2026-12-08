<?php

namespace App\Http\Controllers;

use App\Models\Borrow;
use App\Models\FinePayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pembayaran denda oleh anggota. Gateway-nya simulasi: tidak ada uang yang ditarik,
 * tetapi pelunasan denda di database terjadi sungguhan.
 */
class FinePaymentController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['method' => 'required|in:'.implode(',', array_keys(FinePayment::METHODS))]);
        $user = $request->user();

        $total = $user->unsettledFineTotal();
        if ($total === 0) {
            return redirect()->route('member.borrows')->with('error', 'Tidak ada denda yang perlu dibayar.');
        }

        $payment = DB::transaction(function () use ($user, $data, $total) {
            // Satu tagihan aktif per anggota: tagihan lama diperbarui, bukan diduplikasi.
            $payment = $user->finePayments()->where('status', FinePayment::STATUS_PENDING)->lockForUpdate()->first();
            if ($payment) {
                $payment->update(['method' => $data['method'], 'amount' => $total]);

                return $payment;
            }

            return $user->finePayments()->create([
                'reference' => 'DND-'.now(config('library.timezone'))->format('ymd').'-'.Str::upper(Str::random(6)),
                'method' => $data['method'],
                'amount' => $total,
            ]);
        });

        return redirect()->route('fine-payment.show', $payment);
    }

    public function show(Request $request, FinePayment $payment)
    {
        $this->authorizeOwner($request, $payment);

        if ($payment->isPending()) {
            $current = $request->user()->unsettledFineTotal();
            if ($current === 0) {
                $payment->update(['status' => FinePayment::STATUS_CANCELLED]);
            } elseif ($current !== $payment->amount) {
                // Denda berubah (mis. dihapuskan pustakawan) sejak tagihan dibuat.
                $payment->update(['amount' => $current]);
            }
        }

        $payment->load('borrows.book');
        $unsettled = $payment->isPending()
            ? $request->user()->borrows()->unsettledFines()->with('book')->get()
            : collect();

        return view('member.payment', compact('payment', 'unsettled'));
    }

    // Simulasi notifikasi "pembayaran berhasil" dari gateway.
    public function pay(Request $request, FinePayment $payment): RedirectResponse
    {
        $this->authorizeOwner($request, $payment);

        $paid = DB::transaction(function () use ($payment) {
            $payment = FinePayment::lockForUpdate()->find($payment->id);
            if (! $payment->isPending()) {
                return null;
            }

            $borrows = Borrow::where('user_id', $payment->user_id)->unsettledFines()->lockForUpdate()->get();
            if ($borrows->isEmpty()) {
                $payment->update(['status' => FinePayment::STATUS_CANCELLED]);

                return 0;
            }

            $now = now();
            Borrow::whereKey($borrows->modelKeys())->update([
                'fine_settled_at' => $now,
                'fine_settlement' => 'paid',
                'fine_payment_id' => $payment->id,
            ]);
            $payment->update([
                'status' => FinePayment::STATUS_PAID,
                'amount' => (int) $borrows->sum('fine_amount'),
                'paid_at' => $now,
            ]);

            return $payment->amount;
        });

        return match (true) {
            $paid === null => redirect()->route('fine-payment.show', $payment)->with('error', 'Tagihan ini sudah tidak aktif.'),
            $paid === 0 => redirect()->route('member.borrows')->with('error', 'Tidak ada denda yang perlu dibayar.'),
            default => redirect()->route('fine-payment.show', $payment)->with('success', 'Pembayaran berhasil. Denda lunas.'),
        };
    }

    public function cancel(Request $request, FinePayment $payment): RedirectResponse
    {
        $this->authorizeOwner($request, $payment);

        $cancelled = FinePayment::whereKey($payment->id)
            ->where('status', FinePayment::STATUS_PENDING)
            ->update(['status' => FinePayment::STATUS_CANCELLED]);

        return redirect()->route('member.borrows')
            ->with($cancelled ? 'success' : 'error', $cancelled ? 'Tagihan dibatalkan.' : 'Tagihan ini sudah tidak aktif.');
    }

    private function authorizeOwner(Request $request, FinePayment $payment): void
    {
        abort_unless($payment->user_id === $request->user()->id, 404);
    }
}
