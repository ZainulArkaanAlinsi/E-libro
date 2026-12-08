<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('books')->orderBy('name')->get();

        return view('admin.categories', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|min:2|max:60']);
        $slug = Str::slug($data['name']);

        if ($slug === '' || Category::where('slug', $slug)->exists()) {
            return redirect()->back()->withErrors(['name' => 'Kategori sudah ada atau nama tidak valid.'])->withInput();
        }

        Category::create(['name' => trim($data['name']), 'slug' => $slug]);

        return redirect()->route('admin.categories')->with('success', 'Kategori ditambahkan');
    }

    public function destroy(Category $category)
    {
        // Buku tetap ada; category_id menjadi null (nullOnDelete).
        $category->delete();

        return redirect()->route('admin.categories')->with('success', 'Kategori dihapus');
    }
}
