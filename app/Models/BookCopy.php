<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookCopy extends Model
{
    public const CIRCULATING = 'circulating';

    public const LOST = 'lost';

    public const WITHDRAWN = 'withdrawn';

    protected $fillable = ['book_id', 'code', 'condition'];

    protected $attributes = [
        'condition' => self::CIRCULATING,
    ];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function isCirculating(): bool
    {
        return $this->condition === self::CIRCULATING;
    }

    /** Kode eksemplar berikutnya untuk buku ini, mis. ELB-000042-03. */
    public static function nextCode(Book $book): string
    {
        $n = static::where('book_id', $book->id)->count() + 1;
        do {
            $code = sprintf('ELB-%06d-%02d', $book->id, $n++);
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
