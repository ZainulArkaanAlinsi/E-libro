@extends('layout.app')

@section('title')
    Edit Book
@endsection

@section('content')
    <section class="py-12 bg-gradient-to-r from-blue-200 to-blue-400">
        <div class="container mx-auto">
            <h1 class="mb-8 text-5xl font-extrabold text-center text-white">Edit Book</h1>

            @if ($errors->any())
                <div class="mb-6">
                    @foreach ($errors->all() as $error)
                        <div
                            class="relative px-4 py-3 mb-2 font-medium text-red-700 bg-red-100 border border-red-400 rounded">
                            <strong class="font-bold">Error!</strong>
                            <span class="block sm:inline">{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <form action={{ route('book.update', $book->slug) }} method="POST"
                class="max-w-lg p-8 mx-auto transition duration-500 ease-in-out transform bg-white rounded-lg shadow-lg hover:scale-105"
                enctype="multipart/form-data">
                @csrf
                <div class="mb-6">
                    <label for="title" class="block mb-2 text-lg font-semibold text-gray-800">Title</label>
                    <input type="text" name="title" id="title"
                        class="w-full p-4 transition duration-200 ease-in-out border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Enter book title" required value="{{ old('title', $book->title) }}">
                </div>
                <div class="mb-6">
                    <label for="author" class="block mb-2 text-lg font-semibold text-gray-800">Author</label>
                    <input type="text" name="author" id="author"
                        class="w-full p-4 transition duration-200 ease-in-out border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Enter author's name" required value="{{ old('author', $book->author) }}">
                </div>
                <div class="mb-6">
                    <label for="description" class="block mb-2 text-lg font-semibold text-gray-800">Description</label>
                    <textarea name="description" id="description" rows="4"
                        class="w-full p-4 transition duration-200 ease-in-out border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Enter book description" required>{{ old('description', $book->description) }}</textarea>
                </div>
                <div class="mb-6">
                    <label for="page_count" class="block mb-2 text-lg font-semibold text-gray-800">Pages</label>
                    <input type="number" name="page_count" id="page_count"
                        class="w-full p-4 transition duration-200 ease-in-out border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Enter number of pages" required value="{{ old('page_count', $book->page_count) }}">
                </div>
                <div class="mb-6">
                    <label for="published_year" class="block mb-2 text-lg font-semibold text-gray-800">Year</label>
                    <input type="number" name="published_year" id="published_year"
                        class="w-full p-4 transition duration-200 ease-in-out border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Enter published year" required
                        value="{{ old('published_year', $book->published_year) }}">
                </div>
                <div class="mb-6">
                    <label for="image" class="block mb-2 text-lg font-semibold text-gray-800">Image</label>
                    @if ($book->image)
                        <img src={{ asset('storage/books-images/' . $book->image) }} alt={{ $book->title }}
                            class="object-contain w-32 h-32 mb-4 bg-gray-300 rounded-md">
                    @endif
                    <input type="file" name="image" id="image" accept="image/*"
                        class="w-full p-4 transition duration-200 ease-in-out border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="flex justify-center">
                    <button type="submit"
                        class="px-6 py-3 font-semibold text-white transition duration-300 ease-in-out transform bg-blue-500 rounded-md shadow-lg hover:bg-blue-600 hover:scale-105">
                        Update
                    </button>
                </div>
            </form>
        </div>
    </section>
@endsection
