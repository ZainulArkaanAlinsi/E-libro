<?php

namespace App\Console\Commands;

use App\Models\Book;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ImportBooks extends Command
{
    protected $signature = 'books:import
        {--subjects=fiction,science,history,fantasy,romance,biography,business,technology,philosophy,mystery : Comma separated Open Library subjects}
        {--limit=30 : Max books per subject}';

    protected $description = 'Import books (title, author, year, pages, cover) from the Open Library API';

    private const SEARCH_URL = 'https://openlibrary.org/search.json';

    public function handle(): int
    {
        $subjects = array_filter(array_map('trim', explode(',', (string) $this->option('subjects'))));
        $limit = max(1, min(100, (int) $this->option('limit')));
        $created = 0;
        $skipped = 0;

        foreach ($subjects as $subject) {
            $docs = $this->fetchSubject($subject, $limit);
            if ($docs === null) {
                $this->warn("Skip subject '{$subject}': request failed");

                continue;
            }

            foreach ($docs as $doc) {
                $attributes = $this->mapDoc($doc, $subject);
                if (! $attributes || Book::where('title', $attributes['title'])->exists()) {
                    $skipped++;

                    continue;
                }

                $attributes['slug'] = Book::uniqueSlug($attributes['title']);
                Book::create($attributes);
                $created++;
            }

            $this->line("  {$subject}: ".count($docs).' fetched');
        }

        $this->info("Imported {$created} books, skipped {$skipped} (duplicate/incomplete).");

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
                'fields' => 'key,title,author_name,first_publish_year,number_of_pages_median,cover_i,first_sentence,subject',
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

        // Wajib punya judul (>=3 huruf), cover, dan tahun dalam rentang kolom YEAR MySQL.
        if (mb_strlen($title) < 3 || empty($doc['cover_i']) || $year < 1901 || $year > 2155) {
            return null;
        }

        $author = Str::limit(implode(', ', array_slice($doc['author_name'] ?? ['Unknown Author'], 0, 3)), 250, '');
        $firstSentence = is_array($doc['first_sentence'] ?? null) ? ($doc['first_sentence'][0] ?? '') : '';
        $topics = implode(', ', array_slice($doc['subject'] ?? [], 0, 5));

        $description = trim($firstSentence) !== ''
            ? $firstSentence
            : "A {$subject} book by {$author}, first published in {$year}.".($topics ? " Topics: {$topics}." : '');

        return [
            'title' => $title,
            'author' => $author,
            'description' => Str::limit($description, 990),
            'page_count' => max(1, (int) ($doc['number_of_pages_median'] ?? 200)),
            'published_year' => $year,
            'image' => 'https://covers.openlibrary.org/b/id/'.$doc['cover_i'].'-L.jpg',
        ];
    }
}
