<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Book extends Model
{
    use HasFactory;

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_UNAVAILABLE = 'unavailable';

    protected $fillable = [
        'title',
        'slug',
        'description',
        'page_count',
        'author',
        'published_year',
        'image',
        'status',
        'borrow_count',
    ];

    protected $attributes = [
        'status' => self::STATUS_AVAILABLE,
        'borrow_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'page_count' => 'integer',
            'borrow_count' => 'integer',
        ];
    }

    public function borrows()
    {
        return $this->hasMany(Borrow::class);
    }

    /**
     * URL cover; placeholder SVG bila buku belum punya gambar.
     */
    public function getCoverUrlAttribute(): string
    {
        if ($this->hasExternalImage()) {
            return $this->image;
        }
        if ($this->image) {
            return asset('storage/book-images/'.$this->image);
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="450" viewBox="0 0 300 450">'
            .'<rect width="300" height="450" fill="#F6BCBA"/>'
            .'<text x="150" y="235" font-family="sans-serif" font-size="28" fill="#6B21A8" text-anchor="middle">No Cover</text>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Cover dari URL luar (mis. hasil import Open Library), bukan file upload.
     */
    public function hasExternalImage(): bool
    {
        return (bool) preg_match('#^https?://#i', (string) $this->image);
    }

    /**
     * Path file upload di disk public, atau null bila tidak ada / URL luar.
     */
    public function storedImagePath(): ?string
    {
        return $this->image && ! $this->hasExternalImage() ? 'book-images/'.$this->image : null;
    }

    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }

    /**
     * Slug unik dari judul; tambah suffix angka bila sudah dipakai buku lain.
     */
    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'book';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
