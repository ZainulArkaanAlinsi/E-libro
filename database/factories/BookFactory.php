<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Book;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Book>
 */
class BookFactory extends Factory
{
    protected $model = Book::class;
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            "title" => $title = rtrim(fake()->unique()->sentence(3), '.'),
            "slug" => \Illuminate\Support\Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            "description" => fake()->text(),
            "page_count" => fake()->numberBetween(50, 900),
            "author" => fake()->name(),
            "published_year" => fake()->numberBetween(1950, (int) date('Y')),
        ];
    }
}
