<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $fillable = ['name', 'slug'];

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public static function findOrCreateByName(string $name): self
    {
        $name = Str::title(trim($name));

        return static::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
    }
}
