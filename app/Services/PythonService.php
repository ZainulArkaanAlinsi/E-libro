<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Klien ke E-libro Python service (FastAPI).
 *
 * Semua method aman dipanggil walau service mati: hasilnya kosong/null,
 * halaman Laravel tetap tampil.
 */
class PythonService
{
    public function enabled(): bool
    {
        return filled(config('services.python.url'));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recommendations(int $bookId, int $limit = 6): array
    {
        return Cache::remember("py:recs:{$bookId}:{$limit}", now()->addMinutes(10), function () use ($bookId, $limit) {
            return $this->get("/books/{$bookId}/recommendations", ['limit' => $limit])['items'] ?? [];
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function stats(): ?array
    {
        return $this->get('/stats');
    }

    /**
     * Render memberi host:port internal tanpa skema; tambahkan http://.
     */
    private function baseUrl(): string
    {
        $url = rtrim((string) config('services.python.url'), '/');

        return preg_match('#^https?://#i', $url) ? $url : 'http://'.$url;
    }

    private function get(string $path, array $query = []): ?array
    {
        if (! $this->enabled()) {
            return null;
        }

        try {
            $response = Http::baseUrl($this->baseUrl())
                ->timeout((int) config('services.python.timeout', 3))
                ->acceptJson()
                ->get($path, $query);

            return $response->successful() ? $response->json() : null;
        } catch (\Throwable $e) {
            Log::warning('Python service unavailable', ['path' => $path, 'error' => $e->getMessage()]);

            return null;
        }
    }
}
