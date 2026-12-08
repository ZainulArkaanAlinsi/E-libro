@extends('layout.app')

@section('title')
    New Book
@endsection

@section('content')
    <section class="py-8 bg-gray-100">
        <div class="container mx-auto">
            <h1 class="text-[#1B75AC] text-center font-extrabold text-4xl font-sans mb-8">New Book</h1>
            <!-- tampilan untuk error ketika validasi -->
            @if ($errors->any())
                <div class="mb-6">
                    @foreach ($errors->all() as $error)
                        <div
                            class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative font-medium animate-pulse mb-2">
                            <strong class="font-bold font-sans ">Error!</strong>
                            <span class="block sm:inline">{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif


            <form action="{{ route('book.store') }}" method="POST"
                class="bg-white shadow-lg rounded-lg p-8 max-w-lg mx-auto
            transition duration-500 ease-in-out transform hover:scale-105"
                enctype="multipart/form-data">
                @csrf
                <div class="mb-6">
                    <label for="title" class="block text-gray-700 text-sm font-medium mb-2">Title</label>
                    <input type="text" name="title" id="title"
                        class="border border-gray-300 rounded-md p-3 w-full focus:outline-none focus:ring-2  focus:ring-[#F3C3B2]  transition duration-200 ease-in-out"
                        placeholder="Enter book title" required>
                </div>
                <div class="mb-6">
                    <label for="author" class="block text-gray-700 text-sm font-medium mb-2">Author</label>
                    <input type="text" name="author" id="author"
                        class="border border-gray-300 rounded-md p-3 w-full focus:outline-none focus:ring-2  focus:ring-[#F3C3B2] transition duration-200 ease-in-out"
                        placeholder="Enter author's name" required>
                </div>
                <div class="mb-6">
                    <label for="description" class="block text-gray-700 text-sm font-medium mb-2">Description</label>
                    <textarea name="description" id="description" rows="4"
                        class="border border-gray-300 rounded-md p-3 w-full focus:outline-none focus:ring-2  focus:ring-[#F3C3B2]  transition duration-200 ease-in-out"
                        placeholder="Enter book description" required></textarea>
                </div>
                <div class="mb-6">
                    <label for="page_count" class="block text-gray-700 text-sm font-medium mb-2">Pages</label>
                    <input type="number" name="page_count" id="page_count"
                        class="border border-gray-300 rounded-md p-3 w-full focus:outline-none focus:ring-2 focus:ring-[#F3C3B2] transition duration-200 ease-in-out"
                        placeholder="Enter number of pages" required>
                </div>
                <div class="mb-6">
                    <label for="published_year" class="block text-gray-700 text-sm font-medium mb-2">Year</label>
                    <input type="number" name="published_year" id="published_year"
                        class="border border-gray-300 rounded-md p-3 w-full focus:outline-none focus:ring-2 focus:ring-[#F3C3B2] transition duration-200 ease-in-out"
                        placeholder="Enter published year" required>
                </div>
                <div class="mb-6">
                    <label for="image" class="block text-gray-700 text-sm font-medium mb-2">Image</label>
                    <input type="file" name="image" id="image" accept="image/*"
                        class="border border-gray-300 rounded-md p-3 w-full focus:outline-none focus:ring-2 focus:ring-[#F3C3B2] transition duration-200 ease-in-out"
                        required>
                </div>
                <div class="flex justify-center">
                    <button type="submit"
                        class="bg-[#46DFB1] text-white px-6 py-3 rounded-md shadow-lg hover:bg-[#F8EBCF] transition duration-300 ease-in-out transform hover:scale-105 font-medium">
                        Save
                    </button>
                </div>
            </form>
        </div>
    </section>
@endsection
