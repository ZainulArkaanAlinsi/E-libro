<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    public const STATUS_WAITING = 'waiting';

    public const STATUS_READY = 'ready';

    public const STATUS_FULFILLED = 'fulfilled';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    public const ACTIVE = [self::STATUS_WAITING, self::STATUS_READY];

    protected $fillable = ['user_id', 'book_id', 'status', 'ready_at', 'expires_at', 'book_copy_id'];

    protected $attributes = [
        'status' => self::STATUS_WAITING,
    ];

    protected function casts(): array
    {
        return [
            'ready_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function copy()
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE);
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE, true);
    }

    /** Siap diambil dan masa simpannya belum habis. */
    public function isHeld(): bool
    {
        return $this->status === self::STATUS_READY && $this->expires_at?->isFuture();
    }

    /** Posisi antrean (1 = berikutnya). Hanya bermakna untuk status waiting. */
    public function queuePosition(): int
    {
        return static::where('book_id', $this->book_id)
            ->where('status', self::STATUS_WAITING)
            ->where('id', '<', $this->id)
            ->count() + 1;
    }
}
