<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;


    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function borrows()
    {
        return $this->hasMany(Borrow::class);
    }

    public function favorites()
    {
        return $this->belongsToMany(Book::class, 'favorites')->withTimestamps();
    }

    public function readingSessions()
    {
        return $this->hasMany(ReadingSession::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /** Boleh mengulas bila pernah meminjam bukunya atau membacanya online. */
    public function canReview(Book $book): bool
    {
        return $this->borrows()->where('book_id', $book->id)
            ->whereIn('status', [Borrow::STATUS_BORROWED, Borrow::STATUS_RETURNED])->exists()
            || $this->readingSessions()->where('book_id', $book->id)->exists();
    }

    public function finePayments()
    {
        return $this->hasMany(FinePayment::class);
    }

    public function unsettledFineTotal(): int
    {
        return (int) $this->borrows()->unsettledFines()->sum('fine_amount');
    }

    /**
     * Alasan anggota belum boleh meminjam atau memesan, atau null bila boleh.
     */
    public function circulationBlockReason(): ?string
    {
        if ($this->borrows()->unsettledFines()->exists()) {
            return 'Lunasi denda terlebih dahulu sebelum meminjam atau memesan buku.';
        }
        if ($this->borrows()->overdue()->exists()) {
            return 'Kembalikan buku yang terlambat terlebih dahulu.';
        }

        return null;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
