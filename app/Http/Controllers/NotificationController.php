<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->paginate(20);

        return view('member.notifications', compact('notifications'));
    }

    // Tandai dibaca lalu buka halaman tujuan notifikasi.
    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        // Hanya tautan internal; data notifikasi tidak boleh membawa pengguna ke situs lain.
        $home = rtrim(url('/'), '/');
        if (! is_string($url) || ($url !== $home && ! str_starts_with($url, $home.'/'))) {
            return redirect()->route('notifications.index');
        }

        return redirect()->to($url);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('notifications.index')->with('success', 'Semua notifikasi ditandai dibaca.');
    }
}
