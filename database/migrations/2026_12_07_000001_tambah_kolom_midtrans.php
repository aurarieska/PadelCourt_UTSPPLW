<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pembayaran Midtrans (Snap, Sandbox).
 * - pesanan.snap_token: token Snap disimpan agar tombol "Bayar" tidak membuat transaksi baru.
 * - transaksi: metode 'midtrans' + kolom data dari Midtrans. Kolom lama (bukti_bayar, id_admin,
 *   tanggal_verifikasi) dibiarkan agar data walk-in dan data lama tetap sah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->string('snap_token', 100)->nullable();
        });

        // varchar(10) tidak cukup untuk nilai baru, dan CHECK lama hanya mengenal 'QRIS'/'tunai'
        DB::statement('ALTER TABLE transaksi DROP CONSTRAINT IF EXISTS chk_transaksi_metode');
        DB::statement('ALTER TABLE transaksi ALTER COLUMN metode_pembayaran TYPE varchar(20)');
        DB::statement("ALTER TABLE transaksi ADD CONSTRAINT chk_transaksi_metode CHECK (metode_pembayaran IN ('QRIS', 'tunai', 'midtrans'))");

        Schema::table('transaksi', function (Blueprint $table) {
            $table->string('id_transaksi_midtrans', 64)->nullable()->unique(); // transaction_id dari Midtrans
            $table->string('tipe_pembayaran', 30)->nullable();               // payment_type: qris, gopay, bank_transfer, ...
            $table->string('status_midtrans', 20)->nullable();               // settlement / capture
            $table->jsonb('respons_midtrans')->nullable();                   // salinan respons Status API (jejak audit)
        });
    }

    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropUnique(['id_transaksi_midtrans']);
            $table->dropColumn(['id_transaksi_midtrans', 'tipe_pembayaran', 'status_midtrans', 'respons_midtrans']);
        });

        DB::statement('ALTER TABLE transaksi DROP CONSTRAINT IF EXISTS chk_transaksi_metode');
        DB::statement("DELETE FROM transaksi WHERE metode_pembayaran = 'midtrans'");
        DB::statement('ALTER TABLE transaksi ALTER COLUMN metode_pembayaran TYPE varchar(10)');
        DB::statement("ALTER TABLE transaksi ADD CONSTRAINT chk_transaksi_metode CHECK (metode_pembayaran IN ('QRIS', 'tunai'))");

        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn('snap_token');
        });
    }
};
