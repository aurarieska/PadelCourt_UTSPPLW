<?php

use App\Models\Pesanan;
use App\Services\MidtransService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Batalkan pesanan daring yang melewati batas bayar (30 menit) dan buka kembali jadwalnya
Artisan::command('pesanan:batalkan-kedaluwarsa', function (MidtransService $midtrans) {
    $jumlah = 0;
    $tenggang = (int) config('midtrans.tenggang_menit', 5);

    $kandidat = Pesanan::where('status_pesanan', Pesanan::STATUS_MENUNGGU_PEMBAYARAN)
        ->whereNotNull('batas_bayar')
        ->where('batas_bayar', '<', now())
        ->get();

    foreach ($kandidat as $pesanan) {
        // ===== Midtrans =====
        // Pesanan yang sudah membuka Snap dicek dulu ke Midtrans (Status API):
        // - sudah settlement  -> jadi lunas, JANGAN dibatalkan
        // - expire/cancel/deny -> dibatalkan oleh sinkronkan()
        // - masih pending / Midtrans tak bisa dihubungi -> tunggu sampai lewat masa tenggang
        // - kunci Midtrans kosong -> tidak bisa dicek, juga tunggu sampai lewat masa tenggang
        if ($pesanan->snap_token && $midtrans->terkonfigurasi()) {
            try {
                $hasil = $midtrans->sinkronkan($pesanan);
            } catch (\Throwable $e) {
                report($e);
                $hasil = MidtransService::HASIL_PENDING;
            }

            if ($hasil === MidtransService::HASIL_BATAL) {
                $jumlah++;
                continue;
            }
            if ($hasil === MidtransService::HASIL_LUNAS) {
                continue;
            }
            if ($hasil === MidtransService::HASIL_PENDING && $pesanan->batas_bayar->gt(now()->subMinutes($tenggang))) {
                continue;
            }
        } elseif ($pesanan->snap_token && $pesanan->batas_bayar->gt(now()->subMinutes($tenggang))) {
            // Snap sudah dibuka tetapi kunci Midtrans kosong, jadi status asli tidak bisa dicek.
            // Perlakukan seperti "pending": tunggu sampai masa tenggang lewat baru dibatalkan.
            Log::warning('Midtrans belum dikonfigurasi; pembatalan pesanan ditunda sampai masa tenggang lewat.', [
                'pesanan' => $pesanan->kode_pesanan,
            ]);
            continue;
        }

        $dibatalkan = DB::transaction(function () use ($pesanan) {
            $p = Pesanan::lockForUpdate()->find($pesanan->id_pesanan);

            if ($p && $p->status_pesanan === Pesanan::STATUS_MENUNGGU_PEMBAYARAN) {
                $p->update(['status_pesanan' => Pesanan::STATUS_BATAL, 'alasan_batal' => 'kedaluwarsa']);
                $p->detail()->update(['aktif' => false]);

                return true;
            }

            return false;
        });

        if ($dibatalkan) {
            $jumlah++;

            if ($pesanan->snap_token) {
                $midtrans->kedaluwarsakan($pesanan->kode_pesanan);
            }
        }
    }

    $this->info("{$jumlah} pesanan dibatalkan.");
})->purpose('Batalkan pesanan yang melewati batas pembayaran');

Schedule::command('pesanan:batalkan-kedaluwarsa')->everyMinute();
