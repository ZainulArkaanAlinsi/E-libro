<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Borrow extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_BORROWED = 'borrowed';

    public const STATUS_RETURNED = 'returned';

    public const STATUS_LOST = 'lost';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'book_id',
        'returned_at',
        'status',
        'closed_at',
        'fine_amount',
        'fine_settled_at',
        'fine_settlement',
        'fine_payment_id',
    ];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    protected function casts(): array
    {
        return [
            'returned_at' => 'datetime',
            'closed_at' => 'datetime',
            'fine_settled_at' => 'datetime',
            'fine_amount' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function finePayment()
    {
        return $this->belongsTo(FinePayment::class);
    }

    /** Denda yang belum dibayar atau dihapuskan. */
    public function scopeUnsettledFines(Builder $query): Builder
    {
        return $query->where('fine_amount', '>', 0)->whereNull('fine_settled_at');
    }

    public function scopeOverdue(Builder $query): Builder
    {
        // Sama dengan aturan denda: terlambat mulai hari setelah tenggat (zona waktu perpustakaan).
        $startOfToday = now(config('library.timezone'))->startOfDay()->setTimezone(config('app.timezone'));

        return $query->where('status', self::STATUS_BORROWED)->where('returned_at', '<', $startOfToday);
    }

    /**
     * Jumlah hari kalender lewat tenggat. `returned_at` adalah tenggat; hari tenggat
     * itu sendiri belum dihitung terlambat.
     */
    public function overdueDays(?Carbon $at = null): int
    {
        if (! $this->returned_at) {
            return 0;
        }

        $tz = config('library.timezone');
        $at = ($at ?? $this->closed_at ?? now())->copy()->setTimezone($tz)->startOfDay();
        $due = $this->returned_at->copy()->setTimezone($tz)->startOfDay();

        return $at->greaterThan($due) ? (int) $due->diffInDays($at, true) : 0;
    }

    /** Masih dipinjam dan sudah lewat hari tenggat (zona waktu perpustakaan). */
    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_BORROWED && $this->overdueDays(now()) > 0;
    }

    /** Perkiraan denda berjalan untuk pinjaman yang belum kembali. */
    public function accruingFine(): int
    {
        return $this->status === self::STATUS_BORROWED
            ? $this->overdueDays(now()) * (int) config('library.fine_per_day')
            : 0;
    }

    public function hasUnsettledFine(): bool
    {
        return $this->fine_amount > 0 && $this->fine_settled_at === null;
    }
}
