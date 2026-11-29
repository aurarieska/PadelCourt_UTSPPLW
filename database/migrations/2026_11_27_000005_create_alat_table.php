<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alat', function (Blueprint $table) {
            $table->increments('id_alat');
            $table->string('nama_alat', 100)->unique();
            $table->integer('harga');
            $table->integer('stok')->default(0);
        });

        // Pengaman di level database: stok tidak boleh minus
        DB::statement('ALTER TABLE alat ADD CONSTRAINT chk_alat_stok CHECK (stok >= 0)');
        DB::statement('ALTER TABLE alat ADD CONSTRAINT chk_alat_harga CHECK (harga > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('alat');
    }
};
