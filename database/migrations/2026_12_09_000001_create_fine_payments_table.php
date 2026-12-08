<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pembayaran denda oleh anggota. Gateway-nya masih simulasi (demo).
        Schema::create('fine_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 32)->unique();
            $table->string('method', 20); // va | qris
            $table->unsignedInteger('amount');
            $table->string('status', 10)->default('pending'); // pending | paid | cancelled
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::table('borrows', function (Blueprint $table) {
            $table->foreignId('fine_payment_id')->nullable()->constrained('fine_payments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('borrows', function (Blueprint $table) {
            $table->dropConstrainedForeignId('fine_payment_id');
        });
        Schema::dropIfExists('fine_payments');
    }
};
