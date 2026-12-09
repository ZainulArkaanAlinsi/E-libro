<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Book extends Model
{
    use HasFactory;

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_UNAVAILABLE = 'unavailable';

    /** Hak baca online terverifikasi publik (public domain, dibaca lewat Internet Archive). */
    public const ACCESS_PUBLIC_DOMAIN = 'public_domain';

    /** Hanya bisa dipinjam fisik; tidak ada salinan digital yang boleh dibagikan. */
    public const ACCESS_PHYSICAL_ONLY = 'physical_only';

    public const ACCESS_TYPES = [
        self::ACCESS_PUBLIC_DOMAIN => 'Public domain — baca online gratis',
        self::ACCESS_PHYSICAL_ONLY => 'Hanya pinjam fisik',
    ];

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
        'category_id',
        'isbn',
        'publisher',
        'ol_key',
        'ia_identifier',
        'access_type',
        'is_published',
    ];

    protected $attributes = [
        'status' => self::STATUS_AVAILABLE,
        'borrow_count' => 0,
        'access_type' => self::ACCESS_PHYSICAL_ONLY,
        'is_published' => true,
    ];

    protected function casts(): array
    {
        return [
            'page_count' => 'integer',
            'borrow_count' => 'integer',
            'published_year' => 'integer',
            'is_published' => 'boolean',
            'rating_count' => 'integer',
            'rating_avg' => 'float',
        ];
    }

    protected static function booted(): void
    {
        // Setiap judul baru (form admin, impor katalog) langsung punya satu eksemplar fisik.
        static::created(function (Book $book) {
            $book->copies()->create(['code' => BookCopy::nextCode($book)]);
        });
    }

    public function copies()
    {
        return $this->hasMany(BookCopy::class);
    }

    public function circulatingCopiesCount(): int
    {
        return $this->copies()->where('condition', BookCopy::CIRCULATING)->count();
    }

    /** Eksemplar beredar dikurangi yang sedang dipinjam/diajukan dan yang disimpan untuk pemesan. */
    public function availableCopiesCount(): int
    {
        $inUse = $this->borrows()->whereIn('status', [Borrow::STATUS_PENDING, Borrow::STATUS_BORROWED])->count()
            + Reservation::where('book_id', $this->id)->where('status', Reservation::STATUS_READY)->count();

        return max(0, $this->circulatingCopiesCount() - $inUse);
    }

    /** Eksemplar beredar yang tidak sedang dipakai, untuk dicatat pada peminjaman/reservasi. */
    public function freeCopy(): ?BookCopy
    {
        $used = $this->borrows()->whereIn('status', [Borrow::STATUS_PENDING, Borrow::STATUS_BORROWED])
            ->whereNotNull('book_copy_id')->pluck('book_copy_id')
            ->merge(Reservation::where('book_id', $this->id)->where('status', Reservation::STATUS_READY)
                ->whereNotNull('book_copy_id')->pluck('book_copy_id'));

        return $this->copies()->where('condition', BookCopy::CIRCULATING)->whereNotIn('id', $used)->orderBy('id')->first();
    }

    /** Samakan kolom status (dipakai katalog & filter) dengan jumlah eksemplar tersedia. */
    public function syncAvailability(): void
    {
        $status = $this->availableCopiesCount() > 0 ? self::STATUS_AVAILABLE : self::STATUS_UNAVAILABLE;
        if ($this->status !== $status) {
            $this->update(['status' => $status]);
        }
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /** Hitung ulang ringkasan rating dari ulasan yang tampil. */
    public function refreshRating(): void
    {
        $stats = $this->reviews()->visible()->selectRaw('COUNT(*) as c, AVG(rating) as a')->first();
        $this->forceFill([
            'rating_count' => (int) $stats->c,
            'rating_avg' => $stats->c ? round((float) $stats->a, 2) : null,
        ])->save();
    }

    public function borrows()
    {
        return $this->hasMany(Borrow::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeReadableOnline(Builder $query): Builder
    {
        return $query->where('access_type', self::ACCESS_PUBLIC_DOMAIN)->whereNotNull('ia_identifier');
    }

    /**
     * Cari judul, penulis, atau ISBN tanpa peduli huruf besar/kecil (SQLite & PostgreSQL).
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%'.addcslashes(mb_strtolower($term), '%_\\').'%';

        return $query->where(function (Builder $q) use ($like, $term) {
            // ESCAPE eksplisit: SQLite tidak punya escape bawaan, PostgreSQL memakai backslash.
            $q->whereRaw("LOWER(title) LIKE ? ESCAPE '\'", [$like])
                ->orWhereRaw("LOWER(author) LIKE ? ESCAPE '\'", [$like])
                ->orWhere('isbn', $term);
        });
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

        $title = e(Str::limit($this->title ?? 'E-Libro', 28));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="450" viewBox="0 0 300 450">'
            .'<rect width="300" height="450" fill="#34483B"/>'
            .'<rect x="18" y="18" width="264" height="414" fill="none" stroke="#A58A69" stroke-width="2"/>'
            .'<text x="150" y="225" font-family="Georgia, serif" font-size="20" fill="#ECEDE6" text-anchor="middle">'.$title.'</text>'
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

    public function isReadableOnline(): bool
    {
        return $this->access_type === self::ACCESS_PUBLIC_DOMAIN && filled($this->ia_identifier);
    }

    /**
     * URL pembaca Internet Archive (BookReader) untuk buku public domain.
     */
    public function readerEmbedUrl(): ?string
    {
        if (! $this->isReadableOnline()) {
            return null;
        }

        return 'https://archive.org/embed/'.rawurlencode($this->ia_identifier);
    }

    public function sourceUrl(): ?string
    {
        return $this->ia_identifier ? 'https://archive.org/details/'.rawurlencode($this->ia_identifier) : null;
    }

    /**
     * Deskripsi singkat dan faktual untuk meta description.
     */
    public function metaDescription(): string
    {
        $parts = [Str::limit(trim(preg_replace('/\s+/', ' ', (string) $this->description)), 100)];
        $parts[] = $this->isReadableOnline()
            ? 'Baca online gratis (public domain) di E-Libro.'
            : 'Tersedia untuk dipinjam di E-Libro.';

        return implode(' ', $parts);
    }

    /**
     * Tahun terbit minimum. Kolom YEAR MySQL hanya menerima 1901-2155;
     * PostgreSQL dan SQLite menyimpannya sebagai integer, jadi karya klasik
     * (mis. public domain abad ke-19) boleh masuk.
     */
    public static function minPublishedYear(): int
    {
        return (new static)->getConnection()->getDriverName() === 'mysql' ? 1901 : 1000;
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
