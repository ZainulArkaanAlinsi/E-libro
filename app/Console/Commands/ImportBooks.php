<?php

namespace App\Console\Commands;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ImportBooks extends Command
{
    protected $signature = 'books:import
        {--subjects=fiction,classics,science,history,fantasy,romance,biography,business,technology,philosophy,mystery,adventure : Comma separated Open Library subjects}
        {--limit=30 : Max books per subject}';

    protected $description = 'Import books (metadata, cover, category, public-domain reading link) from the Open Library API';

    private const SEARCH_URL = 'https://openlibrary.org/search.json';

    private const IA_METADATA_URL = 'https://archive.org/metadata/%s/metadata';

    /** Koleksi Internet Archive yang berarti peminjaman terkontrol, bukan akses publik. */
    private const RESTRICTED_COLLECTIONS = ['inlibrary', 'printdisabled', 'lendinglibrary', 'internetarchivebooks', 'china'];

    public function handle(): int
    {
        $subjects = array_filter(array_map('trim', explode(',', (string) $this->option('subjects'))));
        $limit = max(1, min(100, (int) $this->option('limit')));
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($subjects as $subject) {
            $docs = $this->fetchSubject($subject, $limit);
            if ($docs === null) {
                $this->warn("Skip subject '{$subject}': request failed");

                continue;
            }

            $category = Category::findOrCreateByName(str_replace('_', ' ', $subject));
            $publicItems = $this->verifyPublicDomainItems($docs);

            foreach ($docs as $doc) {
                $attributes = $this->mapDoc($doc, $subject);
                if (! $attributes) {
                    $skipped++;

                    continue;
                }

                $attributes['category_id'] = $category->id;
                $attributes += $this->accessFor($doc, $publicItems);

                $existing = Book::where('title', $attributes['title'])->first();
                if ($existing) {
                    // Lengkapi metadata buku lama tanpa menimpa isian admin.
                    $fill = array_filter(
                        array_intersect_key($attributes, array_flip(['category_id', 'isbn', 'publisher', 'ol_key', 'ia_identifier'])),
                        fn ($value, $key) => blank($existing->{$key}) && filled($value),
                        ARRAY_FILTER_USE_BOTH,
                    );
                    if ($existing->access_type === Book::ACCESS_PHYSICAL_ONLY && ($attributes['access_type'] ?? null) === Book::ACCESS_PUBLIC_DOMAIN && blank($existing->ia_identifier)) {
                        $fill['access_type'] = Book::ACCESS_PUBLIC_DOMAIN;
                    }
                    if ($fill) {
                        $existing->update($fill);
                        $updated++;
                    } else {
                        $skipped++;
                    }

                    continue;
                }

                $attributes['slug'] = Book::uniqueSlug($attributes['title']);
                Book::create($attributes);
                $created++;
            }

            $this->line("  {$subject}: ".count($docs).' fetched');
        }

        $this->info("Imported {$created} books, updated {$updated}, skipped {$skipped} (duplicate/incomplete).");

        return self::SUCCESS;
    }

    private function fetchSubject(string $subject, int $limit): ?array
    {
        $response = Http::timeout(20)
            ->retry(2, 1000, throw: false)
            ->acceptJson()
            ->get(self::SEARCH_URL, [
                'subject' => $subject,
                'limit' => $limit,
                'fields' => 'key,title,author_name,first_publish_year,number_of_pages_median,cover_i,first_sentence,subject,isbn,publisher,ebook_access,ia,public_scan_b',
            ]);

        if (! $response->successful()) {
            return null;
        }

        return $response->json('docs', []);
    }

    private function mapDoc(array $doc, string $subject): ?array
    {
        $title = Str::limit(trim((string) ($doc['title'] ?? '')), 250, '');
        $year = (int) ($doc['first_publish_year'] ?? 0);

        if (mb_strlen($title) < 3 || empty($doc['cover_i']) || $year < Book::minPublishedYear() || $year > 2155) {
            return null;
        }

        $author = Str::limit(implode(', ', array_slice($doc['author_name'] ?? ['Unknown Author'], 0, 3)), 250, '');
        $firstSentence = is_array($doc['first_sentence'] ?? null) ? ($doc['first_sentence'][0] ?? '') : '';
        $topics = implode(', ', array_slice($doc['subject'] ?? [], 0, 5));
        $subjectName = str_replace('_', ' ', $subject);

        $description = trim($firstSentence) !== ''
            ? $firstSentence
            : "A {$subjectName} book by {$author}, first published in {$year}.".($topics ? " Topics: {$topics}." : '');

        $isbn = collect($doc['isbn'] ?? [])->first(fn ($value) => preg_match('/^(97[89])?\d{9}[\dX]$/', (string) $value));

        return [
            'title' => $title,
            'author' => $author,
            'description' => Str::limit($description, 990),
            'page_count' => max(1, (int) ($doc['number_of_pages_median'] ?? 200)),
            'published_year' => $year,
            'image' => 'https://covers.openlibrary.org/b/id/'.$doc['cover_i'].'-L.jpg',
            'isbn' => $isbn ?: null,
            'publisher' => isset($doc['publisher'][0]) ? Str::limit((string) $doc['publisher'][0], 250, '') : null,
            'ol_key' => $doc['key'] ?? null,
        ];
    }

    /**
     * Tandai public domain hanya bila Open Library menyebut akses publik DAN
     * metadata Internet Archive mengonfirmasi item tidak berada di koleksi
     * peminjaman terbatas serta tidak dilindungi hak cipta.
     *
     * @param  array<string, array<string, mixed>|null>  $publicItems
     */
    private function accessFor(array $doc, array $publicItems): array
    {
        foreach ($this->candidateIdentifiers($doc) as $identifier) {
            $meta = $publicItems[$identifier] ?? null;
            if ($meta && $this->sameWork((string) ($doc['title'] ?? ''), (string) ($meta['title'] ?? ''))) {
                return ['access_type' => Book::ACCESS_PUBLIC_DOMAIN, 'ia_identifier' => $identifier];
            }
        }

        return ['access_type' => Book::ACCESS_PHYSICAL_ONLY, 'ia_identifier' => null];
    }

    /**
     * @return list<string>
     */
    private function candidateIdentifiers(array $doc): array
    {
        if (($doc['ebook_access'] ?? null) !== 'public' || empty($doc['public_scan_b'])) {
            return [];
        }

        $ids = array_values(array_filter(
            $doc['ia'] ?? [],
            fn ($id) => is_string($id) && preg_match('/^[A-Za-z0-9._-]{3,100}$/', $id),
        ));

        // Daftar 'ia' mencampur semua edisi & terjemahan; dahulukan identifier
        // yang diawali judul karya, lalu ambil maksimal 6 kandidat.
        $prefix = substr($this->normalize((string) ($doc['title'] ?? '')), 0, 10);
        usort($ids, fn ($a, $b) => (int) ! str_starts_with(strtolower($a), $prefix) <=> (int) ! str_starts_with(strtolower($b), $prefix));

        return array_slice($ids, 0, 6);
    }

    private function normalize(string $text): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower($text));
    }

    /**
     * Judul item Internet Archive harus mirip judul karya (bukan terjemahan/karya lain).
     */
    private function sameWork(string $title, string $itemTitle): bool
    {
        $a = $this->normalize(preg_replace('/[:;(].*$/', '', $title));
        $b = $this->normalize(preg_replace('/[:;(].*$/', '', $itemTitle));
        if ($a === '' || $b === '') {
            return false;
        }
        if (str_starts_with($b, $a) || str_starts_with($a, $b)) {
            return true;
        }
        similar_text($a, $b, $percent);

        return $percent >= 80;
    }

    /**
     * Cek metadata Internet Archive secara paralel (10 request sekaligus).
     * Request yang gagal/timeout dianggap tidak public domain.
     *
     * @return array<string, array<string, mixed>|null> metadata item yang lolos, null bila tidak
     */
    private function verifyPublicDomainItems(array $docs): array
    {
        $identifiers = array_values(array_unique(array_merge(...array_map(fn ($doc) => $this->candidateIdentifiers($doc), $docs ?: [[]]))));
        $result = [];

        foreach (array_chunk($identifiers, 10) as $chunk) {
            $responses = Http::pool(fn ($pool) => array_map(
                fn ($id) => $pool->as($id)->timeout(8)->acceptJson()->get(sprintf(self::IA_METADATA_URL, $id)),
                $chunk,
            ));

            foreach ($chunk as $id) {
                $response = $responses[$id] ?? null;
                $meta = $response instanceof \Illuminate\Http\Client\Response && $response->successful() ? $response->json('result') : null;
                $result[$id] = is_array($meta) && $this->isPublicDomainMetadata($meta) ? $meta : null;
            }
        }

        return $result;
    }

    private function isPublicDomainMetadata(array $meta): bool
    {
        if (($meta['mediatype'] ?? null) !== 'texts') {
            return false;
        }

        // Katalog ini berbahasa Inggris (Open Library); tolak terjemahan.
        $languages = array_map('strtolower', (array) ($meta['language'] ?? []));
        if ($languages && ! array_intersect($languages, ['eng', 'english', 'en'])) {
            return false;
        }

        $restricted = filter_var($meta['access-restricted-item'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $collections = array_map('strtolower', (array) ($meta['collection'] ?? []));
        if ($restricted || array_intersect($collections, self::RESTRICTED_COLLECTIONS)) {
            return false;
        }

        $status = strtolower((string) ($meta['possible-copyright-status'] ?? ''));
        $year = (int) substr((string) ($meta['date'] ?? ''), 0, 4);

        return str_contains($status, 'not_in_copyright')
            || str_contains($status, 'public domain')
            || str_contains($status, 'unaware of any copyright')
            || ($year > 0 && $year < 1929);
    }
}
