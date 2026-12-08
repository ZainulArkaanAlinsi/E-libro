<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Borrow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FineController extends Controller
{
    public function index(Request $request)
    {
        $settled = $request->query('status') === 'settled';

        $fines = Borrow::with(['user', 'book', 'finePayment'])
            ->where('fine_amount', '>', 0)
            ->when($settled, fn ($q) => $q->whereNotNull('fine_settled_at'), fn ($q) => $q->whereNull('fine_settled_at'))
            ->latest($settled ? 'fine_settled_at' : 'closed_at')
            ->paginate(20)
            ->withQueryString();

        $outstanding = (int) Borrow::unsettledFines()->sum('fine_amount');
        $accruing = Borrow::overdue()->get()->sum(fn (Borrow $b) => $b->accruingFine());

        return view('admin.fines', compact('fines', 'settled', 'outstanding', 'accruing'));
    }

    // Catat denda lunas (dibayar di meja sirkulasi) atau dihapuskan oleh pustakawan.
    public function settle(Request $request, Borrow $borrow): RedirectResponse
    {
        $data = $request->validate(['settlement' => 'required|in:paid,waived']);

        $ok = DB::transaction(function () use ($borrow, $data) {
            $borrow = Borrow::lockForUpdate()->find($borrow->id);
            if (! $borrow->hasUnsettledFine()) {
                return false;
            }
            $borrow->update(['fine_settled_at' => now(), 'fine_settlement' => $data['settlement']]);

            return true;
        });

        if (! $ok) {
            return redirect()->back()->with('error', 'Denda ini sudah diselesaikan.');
        }

        return redirect()->back()->with('success', $data['settlement'] === 'paid' ? 'Denda dicatat lunas.' : 'Denda dihapuskan.');
    }
}
