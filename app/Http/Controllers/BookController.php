<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// use Illuminate\Support\Facades\DB;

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


    //Gunanya untuk menyimpan data yang diinputkan oleh user dan menyimpannya ke dalam database. serta melakukan validasi data yang diinputkan oleh user.
    public function store(Request $request)
    {
        // validasi data yang diinputkan oleh user
        $request->validate([
            "title" => "required|unique:books|max:255|min:3",
            "description" => "required|max:1000|min:10",
            "page_count" => "required|numeric|min:1",
            "author" => "required|max:255|min:3",
            "published_year" => "required|numeric|digits:4",
            "image" => "required|image|mimes:jpeg,png,jpg,gif,svg|max:2048",


        ], [
            // "title" => "Judul buku harus diisi",
            "title.required" => "Judul buku harus diisi",
            "title.unique" => "Judul buku sudah ada",
            "title.max" => "Judul buku maksimal 255 karakter",
            "title.min" => "Judul buku minimal 3 karakter",


            // "description" => "Deskripsi buku harus diisi",
            "description.required" => "Deskripsi buku harus diisi",
            "description.max" => "Deskripsi buku maksimal 1000 karakter",
            "description.min" => "Deskripsi buku minimal 10 karakter",

            // "page_count" => "Jumlah halaman buku harus diisi",
            "page_count.required" => "Jumlah halaman buku harus diisi",
            "page_count.numeric" => "Jumlah halaman buku harus berupa angka",
            "page_count.min" => "Jumlah halaman buku minimal 1",

            // "author" => "Penulis buku harus diisi",
            "author.required" => "Penulis buku harus diisi",
            "author.max" => "Penulis buku maksimal 255 karakter",
            "author.min" => "Penulis buku minimal 3 karakter",

            // "published_year" => "Tahun terbit buku harus diisi",
            "published_year.required" => "Tahun terbit buku harus diisi",
            "published_year.numeric" => "Tahun terbit buku harus berupa angka",
            "published_year.digits" => "Tahun terbit buku harus berupa 4 angka",

            // "image" => "Gambar buku harus diisi",
            "image.required" => "Gambar buku harus diisi",
            "image.image" => "Gambar buku harus berupa gambar",
            "image.max" => "Gambar buku maksimal 2MB",
        ]);
        try {
            // Mengambil data file yang diupload
            $image = $request->file("image");
            // rename the uploaded image
            $renamedImage  = time() . "-" . rand(min: 1, max: 1000) . "." . $image->getClientOriginalExtension();
            // store the image into specific folder
            $image->storeAs("book-images", $renamedImage, "public");

            // negbuat slug nya biat bisa bercabang 
            $slugTitle = Str::slug($request->title);


            // cara kedua menambahkan data ke database
            $book = Book::create([
                "title" => $request->title,
                "slug" => $slugTitle,
                "description" => $request->description,
                "page_count" => $request->page_count,
                "author" => $request->author,
                "published_year" => $request->published_year,
                "image" => $renamedImage,
            ]);
            if ($book) {

                return redirect()->route("book.index")->with("success", "Book has been created successfully");
            } else {
                throw new \Exception("Failed to create book");
            }
        } catch (\Exception $e) {
            return redirect()->back()->with("error", $e->getMessage())->withInput(request()->all());
        }
    }


    public function show(Request $request)
    {
        $book = Book::where("slug", $request->slug)->first();
        return view("books.detail", compact("book"));
    }

    public function edit(Request $request)
    {
        $book = Book::where("slug", $request->slug)->first();
        return view("books.edit", compact("book"));
    }
    public function update(Request $request)
    {
        // validasi data yang diinputkan oleh user
        $request->validate([


            "title" => "required|unique:books|max:255|min:3",
            "description" => "required|max:1000|min:10",
            "page_count" => "required|numeric|min:1",
            "author" => "required|max:255|min:3",
            "published_year" => "required|numeric|digits:4",
            "image" => "required|image|mimes:jpeg,png,jpg,gif,svg|max:2048",

        ], [


            // "title" => "Judul buku harus diisi",
            "title.required" => "Judul buku harus diisi",
            "title.unique" => "Judul buku sudah ada",
            "title.max" => "Judul buku maksimal 255 karakter",
            "title.min" => "Judul buku minimal 3 karakter",



            // "description" => "Deskripsi buku harus diisi",
            "description.required" => "Deskripsi buku harus diisi",
            "description.max" => "Deskripsi buku maksimal 1000 karakter",
            "description.min" => "Deskripsi buku minimal 10 karakter",

            // "page_count" => "Jumlah halaman buku harus diisi",
            "page_count.required" => "Jumlah halaman buku harus diisi",
            
            "page_count.min" => "Jumlah halaman buku minimal 1",

            // "author" => "Penulis buku harus diisi",
            "author.required" => "Penulis buku harus diisi",
            "author.max" => "Penulis buku maksimal 255 karakter",
            "author.min" => "Penulis buku minimal 3 karakter",

            // "published_year" => "Tahun terbit buku harus diisi",
            "published_year.required" => "Tahun terbit buku harus diisi",
            "published_year.numeric" => "Tahun terbit buku harus berupa angka",
            "published_year.digits" => "Tahun terbit buku harus berupa 4 angka",

            // "image" => "Gambar buku harus diisi",
            "image.required" => "Gambar buku harus diisi",
            "image.image" => "Gambar buku harus berupa gambar",
            "image.max" => "Gambar buku maksimal 2MB",

        ]);
        try {


            $book = Book::where("slug", $request->slug)->first();
            // mengecek apakah ada file yang diupload
            if ($request->hasFile('image')) {
                //mengecek apakah file ada gambarnya 
                if ($book->image) {
                    // menghapus gambar lama
                    Storage::disk("public")->delete("book-images/" . $book->image);
                }

                $image = $request->file("image");
                $renamedImage  = time() . "-" . rand(min: 1, max: 1000) . "." . $image->getClientOriginalExtension();
                $image->storeAs("book-images", $renamedImage, "public");
            } else {
                $renamedImage = $book->image;
            }

            $slugTitle = Str::slug($request->title);


            // cara kedua menambahkan data ke database
            $book->update([
                "title" => $request->title,
                "slug" => $slugTitle,
                "description" => $request->description,
                "page_count" => $request->page_count,
                "author" => $request->author,
                "published_year" => $request->published_year,
                "image" => $renamedImage,
            ]);
            if ($book) {

                return redirect()->route("book.index")->with("success", "Book has been created successfully");
            } else {
                throw new \Exception("Failed to create book");
            }
        } catch (\Exception $e) {
            dd($e->getMessage());
            return redirect()->back()->with("error", $e->getMessage())->withInput(request()->all());
        }
    }
   
   
    public function destroy(Request $request)
    {
        $book = Book::where("slug", $request->slug)->first();

        if ($book) {
            if ($book->image) {
                Storage::disk("public")->delete("book-images/" . $book->image);
            }
            $book->delete();
            return redirect()->route("book.index")->with("success", "Book deleted successfully");
        }
        return redirect()->back()->with("error", "Book not found");
    } 



}
