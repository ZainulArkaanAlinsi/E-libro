<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Borrow;



class Book extends Model
{

    use HasFactory;
    protected $fillable = [
        "title",
        "slug",
        "description",
        "page_count",
        "author",
        "published_year",
        "image"
    ];
     public function borrows()
    {
        return $this->hasMany(Borrow::class);
    }
}
