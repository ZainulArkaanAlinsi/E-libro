<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrow;
use App\Services\PythonService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


class BookController extends Controller
{
    public function index()
    {
        $books = Book::latest()->paginate(12); // ngebuat cuma manpilkan cuma 10 data doang 
        return view("books.index", compact("books"));
    }

    public function create()
    {
        return view("books.create");
    }


    // Simpan buku baru beserta validasi input.
    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->messages());

        try {
            $data['image'] = $this->storeImage($request);
            $data['slug'] = Book::uniqueSlug($data['title']);

            Book::create($data);

            return redirect()->route('book.index')->with('success', 'Book has been created successfully');
        } catch (\Throwable $e) {
            report($e);

            return redirect()->back()->with('error', 'Failed to create book')->withInput();
        }
    }

    public function show(Request $request, PythonService $python)
    {
        $book = Book::where('slug', $request->slug)->firstOrFail();
        $recommendations = $python->recommendations($book->id);

        return view('books.detail', compact('book', 'recommendations'));
    }

    public function edit(Request $request)
    {
        $book = Book::where('slug', $request->slug)->firstOrFail();

        return view('books.edit', compact('book'));
    }

    public function update(Request $request)
    {
        $book = Book::where('slug', $request->slug)->firstOrFail();

        // Judul boleh sama dengan judul buku ini sendiri; gambar opsional saat edit.
        $data = $request->validate($this->rules($book), $this->messages());

        try {
            if ($request->hasFile('image')) {
                $oldPath = $book->storedImagePath();
                $data['image'] = $this->storeImage($request);
                if ($oldPath) {
                    Storage::disk('public')->delete($oldPath);
                }
            } else {
                unset($data['image']);
            }

            $data['slug'] = Book::uniqueSlug($data['title'], $book->id);
            $book->update($data);

            return redirect()->route('book.index')->with('success', 'Book has been updated successfully');
        } catch (\Throwable $e) {
            report($e);

            return redirect()->back()->with('error', 'Failed to update book')->withInput();
        }
    }

    public function destroy(Request $request)
    {
        $book = Book::where('slug', $request->slug)->first();

        if (! $book) {
            return redirect()->back()->with('error', 'Book not found');
        }

        $hasActiveBorrow = $book->borrows()
            ->whereIn('status', [Borrow::STATUS_PENDING, Borrow::STATUS_BORROWED])
            ->exists();
        if ($hasActiveBorrow) {
            return redirect()->back()->with('error', 'Book is still being borrowed or requested');
        }

        DB::transaction(function () use ($book) {
            // Riwayat peminjaman ikut dihapus agar foreign key tidak menolak.
            $book->borrows()->delete();
            $book->delete();
        });

        if ($path = $book->storedImagePath()) {
            Storage::disk('public')->delete($path);
        }

        return redirect()->route('book.index')->with('success', 'Book deleted successfully');
    }

    private function storeImage(Request $request): string
    {
        $image = $request->file('image');
        $name = time().'-'.Str::random(8).'.'.$image->extension();
        $image->storeAs('book-images', $name, 'public');

        return $name;
    }

    private function rules(?Book $book = null): array
    {
        return [
            'title' => ['required', 'max:255', 'min:3', Rule::unique('books', 'title')->ignore($book?->id)],
            'description' => 'required|max:1000|min:10',
            'page_count' => 'required|integer|min:1',
            'author' => 'required|max:255|min:3',
            'published_year' => 'required|integer|digits:4|min:1901|max:'.(date('Y') + 1),
            'image' => [$book ? 'nullable' : 'required', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ];
    }

    private function messages(): array
    {
        return [
            'title.required' => 'Judul buku harus diisi',
            'title.unique' => 'Judul buku sudah ada',
            'title.max' => 'Judul buku maksimal 255 karakter',
            'title.min' => 'Judul buku minimal 3 karakter',

            'description.required' => 'Deskripsi buku harus diisi',
            'description.max' => 'Deskripsi buku maksimal 1000 karakter',
            'description.min' => 'Deskripsi buku minimal 10 karakter',

            'page_count.required' => 'Jumlah halaman buku harus diisi',
            'page_count.integer' => 'Jumlah halaman buku harus berupa angka',
            'page_count.min' => 'Jumlah halaman buku minimal 1',

            'author.required' => 'Penulis buku harus diisi',
            'author.max' => 'Penulis buku maksimal 255 karakter',
            'author.min' => 'Penulis buku minimal 3 karakter',

            'published_year.required' => 'Tahun terbit buku harus diisi',
            'published_year.integer' => 'Tahun terbit buku harus berupa angka',
            'published_year.digits' => 'Tahun terbit buku harus berupa 4 angka',
            'published_year.min' => 'Tahun terbit minimal 1901',
            'published_year.max' => 'Tahun terbit tidak valid',

            'image.required' => 'Gambar buku harus diisi',
            'image.image' => 'Gambar buku harus berupa gambar',
            'image.mimes' => 'Gambar buku harus berformat jpeg, png, jpg, atau gif',
            'image.max' => 'Gambar buku maksimal 2MB',
        ];
    }
}
