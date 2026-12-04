<?php

namespace App\Services;

use App\Models\Pesanan;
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
        ];

        return Snap::getSnapToken($params);
    }

    // Cadangan kalau webhook tidak masuk (misalnya di localhost).
    public function statusTransaksi(string $orderId): array|object
    {
        return Transaction::status($orderId);
    }
}
