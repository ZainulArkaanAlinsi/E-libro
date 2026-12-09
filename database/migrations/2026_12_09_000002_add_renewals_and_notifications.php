<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Notifikasi di dalam aplikasi (skema standar Laravel database notifications).
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::table('borrows', function (Blueprint $table) {
            $table->unsignedTinyInteger('renewal_count')->default(0);
            $table->timestamp('due_reminder_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('borrows', function (Blueprint $table) {
            $table->dropColumn(['renewal_count', 'due_reminder_sent_at']);
        });
        Schema::dropIfExists('notifications');
    }
};
