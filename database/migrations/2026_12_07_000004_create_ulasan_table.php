<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rating & ulasan pelanggan untuk pesanan daring yang sudah selesai.
 * Satu pesanan hanya boleh punya satu ulasan (id_pesanan unique).
 * Kolom foto hanya berisi nama file; berkasnya ada di storage/app/public/ulasan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ulasan', function (Blueprint $table) {
            $table->increments('id_ulasan');
            $table->unsignedInteger('id_pesanan')->unique();
            $table->unsignedInteger('id_pengguna');            // pelanggan pemberi ulasan
            $table->smallInteger('rating');
            $table->string('teks', 100);
            $table->string('foto', 255)->nullable();
            $table->string('balasan', 500)->nullable();        // balasan admin
            $table->timestamp('dibalas_pada')->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan');
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna');
        });

        DB::statement('ALTER TABLE ulasan ADD CONSTRAINT chk_ulasan_rating CHECK (rating BETWEEN 1 AND 5)');
        DB::statement('ALTER TABLE ulasan ADD CONSTRAINT chk_ulasan_teks CHECK (length(trim(teks)) > 0)');
        // balasan dan waktu balasan selalu terisi bersamaan
        DB::statement('ALTER TABLE ulasan ADD CONSTRAINT chk_ulasan_balasan CHECK ((balasan IS NULL AND dibalas_pada IS NULL) OR (balasan IS NOT NULL AND length(trim(balasan)) > 0 AND dibalas_pada IS NOT NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('ulasan');
    }
};
