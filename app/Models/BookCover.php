<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * File sampul hasil upload admin, disimpan di database (lihat migrasi book_covers).
 */
class BookCover extends Model
{
    protected $fillable = ['filename', 'mime', 'data'];

    protected $hidden = ['data'];

    public static function storeUpload(UploadedFile $file): string
    {
        $filename = time().'-'.Str::random(8).'.'.$file->extension();

        static::create([
            'filename' => $filename,
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'data' => base64_encode((string) file_get_contents($file->getRealPath())),
        ]);

        return $filename;
    }

    public static function deleteFile(?string $filename): void
    {
        if ($filename) {
            static::where('filename', $filename)->delete();
        }
    }

    public function bytes(): string
    {
        return (string) base64_decode($this->data, true);
    }
}
