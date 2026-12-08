<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Katalog publik: kategori, metadata buku (ISBN, penerbit, hak akses digital),
 * favorit anggota, dan riwayat "lanjutkan membaca". Semua kolom baru nullable
 * atau punya default, jadi data lama tetap terbaca.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::table('books', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('isbn', 20)->nullable();
            $table->string('publisher')->nullable();
            $table->string('ol_key')->nullable()->index();
            // Identifier Internet Archive untuk buku yang hak bacanya publik (public domain).
            $table->string('ia_identifier')->nullable();
            $table->string('access_type', 20)->default('physical_only');
            $table->boolean('is_published')->default(true);
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'book_id']);
        });

        Schema::create('reading_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->timestamp('last_opened_at');
            $table->timestamps();
            $table->unique(['user_id', 'book_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_sessions');
        Schema::dropIfExists('favorites');

        Schema::table('books', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropIndex(['ol_key']);
            $table->dropColumn(['isbn', 'publisher', 'ol_key', 'ia_identifier', 'access_type', 'is_published']);
        });

        Schema::dropIfExists('categories');
    }
};
