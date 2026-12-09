<?php

namespace App\Http\Controllers;

use App\Models\BookCover;
use Illuminate\Support\Facades\Storage;

class CoverController extends Controller
{
    // Sajikan sampul upload dari database; file lama di disk public tetap dilayani.
    public function show(string $filename)
    {
        $headers = ['Cache-Control' => 'public, max-age=31536000, immutable', 'X-Content-Type-Options' => 'nosniff'];

        if ($cover = BookCover::where('filename', $filename)->first()) {
            return response($cover->bytes(), 200, $headers + ['Content-Type' => $cover->mime]);
        }

        $path = 'book-images/'.$filename;
        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, $headers);
    }
}
