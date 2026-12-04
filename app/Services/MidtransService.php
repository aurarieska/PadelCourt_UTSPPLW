<?php

namespace App\Services;

use App\Models\Pesanan;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    // Dipanggil sekali per pesanan; token disimpan di kolom snap_token.
    public function buatSnapToken(Pesanan $pesanan): string
    {
        $pesanan->loadMissing('detail.lapangan');

        $params = [
            'transaction_details' => [
                'order_id' => $pesanan->kode_pesanan,
                'gross_amount' => (int) $pesanan->total_harga,
            ],
            'item_details' => $pesanan->detail->map(fn($d) => [
                'id' => 'D' . $d->id_detail_pesanan,
                'price' => (int) $d->harga_satuan,
                'quantity' => 1,
                'name' => Str::limit($d->lapangan->nama_lapangan . ' ' . $d->tanggal_main . ' ' . substr($d->jam_mulai, 0, 5), 50, ''),
            ])->all(),
            'customer_details' => [
                'first_name' => $pesanan->nama_pemesan,
                'phone' => $pesanan->no_telepon_pemesan,
            ],
            'expiry' => ['unit' => 'minutes', 'duration' => 30],
            // GoPay (termasuk GoPay QRIS). 'other_qris' juga ada, tapi butuh diaktifkan dulu di Snap Settings dashboard.
            'enabled_payments' => ['gopay'],
        ];

        return Snap::getSnapToken($params);
    }

    public function statusTransaksi(string $orderId): array|object
    {
        return Transaction::status($orderId);
    }

    // Ambil status asli dari Midtrans lalu terapkan ke pesanan (aman dipanggil berulang).
    // Dipakai oleh webhook dan tombol "Cek status".
    public function sinkronkan(Pesanan $pesanan): void
    {
        try {
            $s = (array) $this->statusTransaksi($pesanan->kode_pesanan);
        } catch (\Throwable $e) {
            // Biasanya 404: pelanggan belum memilih metode bayar, jadi belum ada transaksi di Midtrans.
            Log::info('Midtrans status belum tersedia', ['order' => $pesanan->kode_pesanan, 'pesan' => $e->getMessage()]);
            return;
        }

        if ((int) ($s['gross_amount'] ?? 0) !== (int) $pesanan->total_harga) {
            Log::warning('Midtrans: nominal tidak cocok', ['order' => $pesanan->kode_pesanan]);
            return;
        }

        $status = $s['transaction_status'] ?? null;
        $fraud = $s['fraud_status'] ?? null;

        DB::transaction(function () use ($pesanan, $status, $fraud) {
            $p = Pesanan::lockForUpdate()->findOrFail($pesanan->id_pesanan);

            // Sudah diproses sebelumnya (notifikasi bisa dikirim berulang)
            if ($p->status_pesanan !== Pesanan::STATUS_MENUNGGU_PEMBAYARAN) {
                return;
            }

            $lunas = $status === 'settlement' || ($status === 'capture' && in_array($fraud, [null, 'accept'], true));

            if ($lunas) {
                $p->update(['status_pesanan' => Pesanan::STATUS_TERVERIFIKASI]);
                Transaksi::firstOrCreate(
                    ['id_pesanan' => $p->id_pesanan],
                    [
                        'tanggal_bayar' => now(),
                        'metode_pembayaran' => 'QRIS',
                        'jumlah_bayar' => $p->total_harga,
                    ]
                );
                $p->transaksi()->update(['tanggal_verifikasi' => now()]); // id_admin dibiarkan kosong: otomatis oleh sistem
            } elseif ($status === 'expire') {
                $p->update(['status_pesanan' => Pesanan::STATUS_BATAL, 'alasan_batal' => 'kedaluwarsa']);
                $p->detail()->update(['aktif' => false]); // jadwal dibuka kembali
            } elseif (in_array($status, ['cancel', 'deny', 'failure'], true)) {
                $p->update([
                    'status_pesanan' => Pesanan::STATUS_BATAL,
                    'alasan_batal' => 'ditolak',
                    'catatan_batal' => 'Pembayaran gagal atau dibatalkan oleh penyedia pembayaran.',
                ]);
                $p->detail()->update(['aktif' => false]);
            }
            // 'pending' dan lainnya: tidak ada perubahan
        });
    }
}
