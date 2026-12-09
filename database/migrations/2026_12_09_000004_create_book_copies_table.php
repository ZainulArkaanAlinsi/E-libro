<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Eksemplar fisik. Dipinjam/disimpan diturunkan dari peminjaman & reservasi aktif;
        // kolom condition hanya mencatat apakah eksemplar masih beredar.
        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40)->unique();
            $table->string('condition', 12)->default('circulating'); // circulating | lost | withdrawn
            $table->timestamps();

            $table->index(['book_id', 'condition']);
        });

        Schema::table('borrows', function (Blueprint $table) {
            $table->foreignId('book_copy_id')->nullable()->constrained('book_copies')->nullOnDelete();
        });
        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('book_copy_id')->nullable()->constrained('book_copies')->nullOnDelete();
        });

        // Data lama: setiap buku punya tepat satu eksemplar, dihubungkan ke pemakainya sekarang.
        DB::table('books')->orderBy('id')->select(['id', 'status'])->chunk(200, function ($books) {
            foreach ($books as $book) {
                $now = now();
                $active = DB::table('borrows')->where('book_id', $book->id)
                    ->whereIn('status', ['pending', 'borrowed'])->orderByDesc('id')->value('id');
                $held = $active ? null : DB::table('reservations')->where('book_id', $book->id)
                    ->where('status', 'ready')->orderByDesc('id')->value('id');
                $lostBorrow = ($active || $held || $book->status !== 'unavailable') ? null
                    : DB::table('borrows')->where('book_id', $book->id)->where('status', 'lost')->orderByDesc('id')->value('id');

                $copyId = DB::table('book_copies')->insertGetId([
                    'book_id' => $book->id,
                    'code' => sprintf('ELB-%06d-01', $book->id),
                    'condition' => $lostBorrow ? 'lost' : 'circulating',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if ($active || $lostBorrow) {
                    DB::table('borrows')->where('id', $active ?? $lostBorrow)->update(['book_copy_id' => $copyId]);
                }
                if ($held) {
                    DB::table('reservations')->where('id', $held)->update(['book_copy_id' => $copyId]);
                }

                // Status buku kini diturunkan dari eksemplar: samakan dengan hitungan baru.
                $free = ($lostBorrow ? 0 : 1) - ($active ? 1 : 0) - ($held ? 1 : 0);
                DB::table('books')->where('id', $book->id)->update(['status' => $free > 0 ? 'available' : 'unavailable']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('book_copy_id');
        });
        Schema::table('borrows', function (Blueprint $table) {
            $table->dropConstrainedForeignId('book_copy_id');
        });
        Schema::dropIfExists('book_copies');
    }
};
