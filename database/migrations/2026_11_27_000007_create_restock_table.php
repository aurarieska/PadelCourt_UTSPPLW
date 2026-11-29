<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restock', function (Blueprint $table) {
            $table->increments('id_restock');
            $table->unsignedInteger('id_alat');
            $table->unsignedInteger('id_admin'); // pelaku
            $table->integer('jumlah');
            $table->timestamp('tanggal_restock')->useCurrent(); // waktu kejadian
            $table->string('catatan', 255)->nullable();         // misalnya nama pemasok

            $table->foreign('id_alat')->references('id_alat')->on('alat')->restrictOnDelete();
            $table->foreign('id_admin')->references('id_pengguna')->on('pengguna');
        });

        DB::statement('ALTER TABLE restock ADD CONSTRAINT chk_restock_jumlah CHECK (jumlah > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('restock');
    }
};
