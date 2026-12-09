<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookCover;
use App\Models\Borrow;
use App\Models\Category;
use App\Models\Reservation;
use App\Services\Circulation;
use App\Services\PythonService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


class BookController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $books = Book::with('category')->search($q)->latest()->paginate(15)->withQueryString();

        return view('admin.books.index', compact('books', 'q'));
    }

    public function create()
    {
        return view('admin.books.form', ['book' => new Book, 'categories' => Category::orderBy('name')->get()]);
    }


    // Simpan buku baru beserta validasi input.
    public function store(Request $request)
    {
        $data = $this->normalize($request, $request->validate(
            $this->rules() + ['copies' => 'nullable|integer|between:1,50'],
            $this->messages()
        ));
        $copies = (int) ($data['copies'] ?? 1);
        unset($data['copies']);

        try {
            $data['image'] = $this->storeImage($request);
            $data['slug'] = Book::uniqueSlug($data['title']);

            DB::transaction(function () use ($data, $copies) {
                // Eksemplar pertama dibuat otomatis oleh Book::booted().
                $book = Book::create($data);
                for ($i = 1; $i < $copies; $i++) {
                    $book->copies()->create(['code' => BookCopy::nextCode($book)]);
                }
            });

            return redirect()->route('book.index')->with('success', 'Buku ditambahkan.');
        } catch (\Throwable $e) {
            report($e);

            return redirect()->back()->with('error', 'Gagal menambahkan buku, coba lagi.')->withInput();
        }
    }

    public function show(Request $request, PythonService $python, Circulation $circulation)
    {
        $book = Book::published()->with('category')->where('slug', $request->slug)->firstOrFail();
        if ($circulation->expireHolds($book->id) > 0) {
            $book->refresh();
        }

        $recommendations = collect($python->recommendations($book->id));
        if ($recommendations->isNotEmpty()) {
            $visible = Book::published()->whereIn('slug', $recommendations->pluck('slug'))->pluck('slug')->all();
            $recommendations = $recommendations->whereIn('slug', $visible)->values();
        }
        if ($recommendations->isEmpty() && $book->category_id) {
            // Cadangan bila layanan Python tidak tersedia: buku lain di kategori yang sama.
            $recommendations = Book::published()->where('category_id', $book->category_id)
                ->whereKeyNot($book->id)->inRandomOrder()->take(6)->get()
                ->map(fn (Book $b) => ['title' => $b->title, 'slug' => $b->slug, 'author' => $b->author, 'image' => $b->cover_url]);
        }

        $user = $request->user();
        $myBorrow = $user ? $user->borrows()->where('book_id', $book->id)
            ->whereIn('status', [Borrow::STATUS_PENDING, Borrow::STATUS_BORROWED])->latest()->first() : null;
        $isFavorite = $user ? $user->favorites()->whereKey($book->id)->exists() : false;
        $myReservation = $user ? $user->reservations()->where('book_id', $book->id)->active()->first() : null;
        $queueLength = Reservation::where('book_id', $book->id)->where('status', Reservation::STATUS_WAITING)->count();

        $reviews = $book->reviews()->visible()->with('user:id,name')->latest()->take(20)->get();
        $myReview = $user ? $user->reviews()->where('book_id', $book->id)->first() : null;
        $canReview = $user && ! $user->isAdmin() && ($myReview || $user->canReview($book));

        return view('public.book', compact('book', 'recommendations', 'myBorrow', 'isFavorite', 'myReservation', 'queueLength', 'reviews', 'myReview', 'canReview'));
    }

    public function edit(Request $request)
    {
        $book = Book::where('slug', $request->slug)->firstOrFail();

        return view('admin.books.form', ['book' => $book, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(Request $request)
    {
        $book = Book::where('slug', $request->slug)->firstOrFail();

        // Judul boleh sama dengan judul buku ini sendiri; gambar opsional saat edit.
        $data = $this->normalize($request, $request->validate($this->rules($book), $this->messages()));

        try {
            if ($request->hasFile('image')) {
                $oldPath = $book->storedImagePath();
                $data['image'] = $this->storeImage($request);
                if ($oldPath) {
                    BookCover::deleteFile($book->image);
                    Storage::disk('public')->delete($oldPath);
                }
            } else {
                unset($data['image']);
            }

            $data['slug'] = Book::uniqueSlug($data['title'], $book->id);
            $book->update($data);

            return redirect()->route('book.index')->with('success', 'Perubahan buku disimpan.');
        } catch (\Throwable $e) {
            report($e);

            return redirect()->back()->with('error', 'Gagal menyimpan buku, coba lagi.')->withInput();
        }
    }

    public function destroy(Request $request)
    {
        $book = Book::where('slug', $request->slug)->first();

        if (! $book) {
            return redirect()->back()->with('error', 'Buku tidak ditemukan.');
        }

        // Peminjaman aktif atau denda yang belum selesai ikut terhapus bila buku dihapus.
        $hasActiveBorrow = $book->borrows()
            ->where(fn ($q) => $q->whereIn('status', [Borrow::STATUS_PENDING, Borrow::STATUS_BORROWED])
                ->orWhere(fn ($q) => $q->where('fine_amount', '>', 0)->whereNull('fine_settled_at')))
            ->exists();
        if ($hasActiveBorrow) {
            return redirect()->back()->with('error', 'Buku masih dipinjam, diajukan, atau punya denda yang belum selesai.');
        }

        DB::transaction(function () use ($book) {
            // Riwayat peminjaman ikut dihapus agar foreign key tidak menolak.
            $book->borrows()->delete();
            $book->delete();
        });

        if ($path = $book->storedImagePath()) {
            BookCover::deleteFile($book->image);
            Storage::disk('public')->delete($path);
        }

        return redirect()->route('book.index')->with('success', 'Buku dihapus.');
    }

    private function normalize(Request $request, array $data): array
    {
        $data['access_type'] = $data['access_type'] ?? Book::ACCESS_PHYSICAL_ONLY;
        if ($data['access_type'] !== Book::ACCESS_PUBLIC_DOMAIN) {
            $data['ia_identifier'] = null;
        }
        if ($request->has('is_published')) {
            $data['is_published'] = $request->boolean('is_published');
        }

        return $data;
    }

    private function storeImage(Request $request): string
    {
        return BookCover::storeUpload($request->file('image'));
    }

    private function rules(?Book $book = null): array
    {
        return [
            'title' => ['required', 'max:255', 'min:3', Rule::unique('books', 'title')->ignore($book?->id)],
            'description' => 'required|max:1000|min:10',
            'page_count' => 'required|integer|min:1',
            'author' => 'required|max:255|min:3',
            'published_year' => 'required|integer|digits:4|min:'.Book::minPublishedYear().'|max:'.(date('Y') + 1),
            'image' => [$book ? 'nullable' : 'required', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
            'category_id' => 'nullable|exists:categories,id',
            'isbn' => ['nullable', 'regex:/^(97[89])?\d{9}[\dX]$/'],
            'publisher' => 'nullable|string|max:255',
            'access_type' => ['nullable', Rule::in(array_keys(Book::ACCESS_TYPES))],
            'ia_identifier' => ['nullable', 'required_if:access_type,'.Book::ACCESS_PUBLIC_DOMAIN, 'regex:/^[A-Za-z0-9._-]{3,100}$/'],
            'is_published' => 'boolean',
        ];
    }

    private function messages(): array
    {
        return [
            'title.required' => 'Judul buku harus diisi',
            'title.unique' => 'Judul buku sudah ada',
            'title.max' => 'Judul buku maksimal 255 karakter',
            'title.min' => 'Judul buku minimal 3 karakter',

            'isbn.regex' => 'ISBN harus 10 atau 13 digit tanpa tanda hubung',
            'ia_identifier.required_if' => 'Buku public domain wajib punya identifier Internet Archive',
            'ia_identifier.regex' => 'Identifier Internet Archive tidak valid',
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
