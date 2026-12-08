<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Borrow;
use App\Models\User;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $members = User::where('role', 'user')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.addcslashes(mb_strtolower($q), '%_\\').'%';
                $query->where(fn ($w) => $w->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", [$like])->orWhereRaw("LOWER(email) LIKE ? ESCAPE '\\'", [$like]));
            })
            ->withCount([
                'borrows',
                'borrows as active_borrows_count' => fn ($b) => $b->where('status', Borrow::STATUS_BORROWED),
            ])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.members', compact('members', 'q'));
    }
}
