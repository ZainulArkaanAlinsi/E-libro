<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Sampul hasil upload disimpan di database, bukan di disk: disk instance Render
// bersifat sementara sehingga file upload hilang setiap deploy.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_covers', function (Blueprint $table) {
            $table->id();
            $table->string('filename')->unique();
            $table->string('mime', 50);
            // Base64 agar aman di SQLite dan Postgres tanpa penanganan bytea.
            $table->longText('data');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_covers');
    }
};
