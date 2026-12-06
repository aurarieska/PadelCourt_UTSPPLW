<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reschedule.
 * reschedule        = header permintaan (1 per pesanan selama menunggu/disetujui).
 * reschedule_detail = sesi yang dipindah: nilai lama dan nilai baru (riwayat).
 * Baris detail_pesanan diubah di tempat saat disetujui, jadi uq_jadwal_aktif tetap berlaku.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reschedule', function (Blueprint $table) {
            $table->increments('id_reschedule');
            $table->unsignedInteger('id_pesanan');
            $table->unsignedInteger('id_pengguna');           // pelanggan yang mengajukan
            $table->text('alasan');                           // wajib (C5)
            $table->string('status', 10)->default('menunggu');
            $table->text('alasan_tolak')->nullable();         // wajib bila ditolak (C6)
            $table->unsignedInteger('id_admin')->nullable();  // admin yang memproses
            $table->timestamp('tanggal_pengajuan')->useCurrent();
            $table->timestamp('tanggal_diproses')->nullable();

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan');
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna');
            $table->foreign('id_admin')->references('id_pengguna')->on('pengguna');
        });

        DB::statement("ALTER TABLE reschedule ADD CONSTRAINT chk_reschedule_status CHECK (status IN ('menunggu', 'disetujui', 'ditolak'))");
        DB::statement('ALTER TABLE reschedule ADD CONSTRAINT chk_reschedule_alasan CHECK (length(trim(alasan)) > 0)');
        DB::statement("ALTER TABLE reschedule ADD CONSTRAINT chk_reschedule_ditolak CHECK (status <> 'ditolak' OR (alasan_tolak IS NOT NULL AND length(trim(alasan_tolak)) > 0))");
        DB::statement("ALTER TABLE reschedule ADD CONSTRAINT chk_reschedule_diproses CHECK (status = 'menunggu' OR (id_admin IS NOT NULL AND tanggal_diproses IS NOT NULL))");

        // Kuota C4: maksimal 1 permintaan berstatus menunggu/disetujui per pesanan (yang ditolak tidak dihitung)
        DB::statement("CREATE UNIQUE INDEX uq_reschedule_kuota ON reschedule (id_pesanan) WHERE status IN ('menunggu', 'disetujui')");

        Schema::create('reschedule_detail', function (Blueprint $table) {
            $table->increments('id_reschedule_detail');
            $table->unsignedInteger('id_reschedule');
            $table->unsignedInteger('id_detail_pesanan');
            $table->unsignedInteger('id_lapangan');   // lapangan tetap, disimpan sebagai riwayat
            $table->date('tanggal_lama');
            $table->time('jam_lama');
            $table->date('tanggal_baru');
            $table->time('jam_baru');

            $table->foreign('id_reschedule')->references('id_reschedule')->on('reschedule')->cascadeOnDelete();
            $table->foreign('id_detail_pesanan')->references('id_detail_pesanan')->on('detail_pesanan');
            $table->foreign('id_lapangan')->references('id_lapangan')->on('lapangan');

            $table->unique(['id_reschedule', 'id_detail_pesanan'], 'uq_reschedule_detail_sesi');
        });

        DB::statement('ALTER TABLE reschedule_detail ADD CONSTRAINT chk_reschedule_detail_beda CHECK ((tanggal_lama, jam_lama) <> (tanggal_baru, jam_baru))');
    }

    public function down(): void
    {
        Schema::dropIfExists('reschedule_detail');
        DB::statement('DROP INDEX IF EXISTS uq_reschedule_kuota');
        Schema::dropIfExists('reschedule');
    }
};
