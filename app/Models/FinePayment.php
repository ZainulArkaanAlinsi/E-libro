<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinePayment extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    public const METHODS = [
        'va' => 'Virtual account',
        'qris' => 'QRIS',
    ];

    protected $fillable = ['user_id', 'reference', 'method', 'amount', 'status', 'paid_at'];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function borrows()
    {
        return $this->hasMany(Borrow::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? $this->method;
    }

    /** Nomor virtual account tiruan untuk tampilan demo. */
    public function demoVaNumber(): string
    {
        return '8808'.str_pad((string) $this->id, 10, '0', STR_PAD_LEFT);
    }
}
