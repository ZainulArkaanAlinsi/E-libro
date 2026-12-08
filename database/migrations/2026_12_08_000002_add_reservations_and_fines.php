<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            // waiting → ready → fulfilled; atau cancelled / expired.
            $table->string('status', 20)->default('waiting');
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['book_id', 'status']);
            $table->index(['user_id', 'status']);
            $table->index(['status', 'expires_at']);
        });

        Schema::table('borrows', function (Blueprint $table) {
            // `returned_at` sejak awal dipakai sebagai tenggat; tanggal kembali sebenarnya disimpan terpisah.
            $table->timestamp('closed_at')->nullable();
            $table->unsignedInteger('fine_amount')->default(0);
            $table->timestamp('fine_settled_at')->nullable();
            $table->string('fine_settlement', 10)->nullable(); // paid | waived
        });
    }

    public function down(): void
    {
        Schema::table('borrows', function (Blueprint $table) {
            $table->dropColumn(['closed_at', 'fine_amount', 'fine_settled_at', 'fine_settlement']);
        });
        Schema::dropIfExists('reservations');
    }
};
