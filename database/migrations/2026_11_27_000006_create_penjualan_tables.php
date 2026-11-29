<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penjualan', function (Blueprint $table) {
            $table->increments('id_penjualan');
            $table->unsignedInteger('id_pesanan')->nullable(); // opsional: penjualan terkait pesanan lapangan
            $table->unsignedInteger('id_admin');                // pelaku
            $table->timestamp('tanggal_jual')->useCurrent();    // waktu kejadian
            $table->integer('total_harga');

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan');
            $table->foreign('id_admin')->references('id_pengguna')->on('pengguna');
        });

        Schema::create('detail_penjualan', function (Blueprint $table) {
            $table->increments('id_detail_penjualan');
            $table->unsignedInteger('id_penjualan');
            $table->unsignedInteger('id_alat');
            $table->integer('jumlah');
            $table->integer('harga_satuan'); // snapshot harga saat dijual

            $table->foreign('id_penjualan')->references('id_penjualan')->on('penjualan');
            $table->foreign('id_alat')->references('id_alat')->on('alat')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE detail_penjualan ADD CONSTRAINT chk_detail_penjualan_jumlah CHECK (jumlah > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_penjualan');
        Schema::dropIfExists('penjualan');
    }
};
