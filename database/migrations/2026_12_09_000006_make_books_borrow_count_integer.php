<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// books.borrow_count dibuat string sejak awal. SQLite tetap bisa menambahnya,
// tetapi Postgres menolak "varchar + integer" sehingga menyetujui pinjam gagal.
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE books ALTER COLUMN borrow_count DROP DEFAULT');
            DB::statement("ALTER TABLE books ALTER COLUMN borrow_count TYPE integer USING COALESCE(NULLIF(borrow_count, '')::integer, 0)");
            DB::statement('ALTER TABLE books ALTER COLUMN borrow_count SET DEFAULT 0');

            return;
        }

        Schema::table('books', function (Blueprint $table) {
            $table->integer('borrow_count')->default(0)->change();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE books ALTER COLUMN borrow_count DROP DEFAULT');
            DB::statement('ALTER TABLE books ALTER COLUMN borrow_count TYPE varchar(255) USING borrow_count::varchar');
            DB::statement("ALTER TABLE books ALTER COLUMN borrow_count SET DEFAULT '0'");

            return;
        }

        Schema::table('books', function (Blueprint $table) {
            $table->string('borrow_count')->default('0')->change();
        });
    }
};
