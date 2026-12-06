<?php

namespace App\Services;

use App\Models\Pesanan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;
use RuntimeException;

/**
 * Pembayaran Midtrans Snap (SANDBOX).
 *
 * Alur:
 * 1. Pelanggan klik "Bayar"  -> buatSnapToken()  -> Snap.js membuka popup.
 * 2. Midtrans mengirim webhook -> signatureValid() -> sinkronkan() (status asli diambil lewat Status API).
 * 3. Pelanggan kembali / klik "Cek status" -> sinkronkan().
 * Semua perubahan status lewat terapkanStatus() yang idempoten (aman dipanggil berkali-kali).
 */
class MidtransService
{
    public const HASIL_LUNAS = 'lunas';
    public const HASIL_BATAL = 'batal';
    public const HASIL_PENDING = 'pending';
    public const HASIL_TIDAK_ADA = 'tidak-ada';   // belum ada transaksi di Midtrans (pelanggan belum memilih metode)
    public const HASIL_DIABAIKAN = 'diabaikan';   // data tidak cocok / status sudah final

    public function __construct()
    {
        Config::$serverKey = (string) config('midtrans.server_key');
        Config::$clientKey = (string) config('midtrans.client_key');
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function terkonfigurasi(): bool
    {
        return filled(config('midtrans.server_key')) && filled(config('midtrans.client_key'));
    }

    /**
     * Parameter Snap. Kedaluwarsa Midtrans dibuat TIDAK MELEBIHI batas_bayar:
     * start_time = sekarang, durasi = sisa menit (dibulatkan ke bawah).
     */
    public function parameterSnap(Pesanan $pesanan): array
    {
        $pesanan->loadMissing('detail.lapangan', 'pengguna');

        $sisaMenit = (int) floor(now()->diffInSeconds($pesanan->batas_bayar, false) / 60);

        return [
            'transaction_details' => [
                'order_id' => $pesanan->kode_pesanan,
                'gross_amount' => (int) $pesanan->total_harga,
            ],
            'item_details' => $pesanan->detail->map(fn($d) => [
                'id' => 'SESI-' . $d->id_detail_pesanan,
                'price' => (int) $d->harga_satuan,
                'quantity' => 1,
                // Midtrans membatasi nama item 50 karakter
                'name' => Str::limit($d->lapangan->nama_lapangan . ' ' . $d->tanggal_main . ' ' . substr($d->jam_mulai, 0, 5), 50, ''),
            ])->values()->all(),
            'customer_details' => [
                'first_name' => $pesanan->nama_pemesan,
                'email' => $pesanan->pengguna?->email,
                'phone' => $pesanan->no_telepon_pemesan,
            ],
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit' => 'minute',
                'duration' => max(1, $sisaMenit),
            ],
            'callbacks' => [
                'finish' => route('pelanggan.pesanan.cek', $pesanan),
            ],
        ];
    }

    public function buatSnapToken(Pesanan $pesanan): string
    {
        $this->pastikanTerkonfigurasi();

        return $this->kirimKeSnap($this->parameterSnap($pesanan));
    }

    // Satu-satunya pemanggilan Snap API (dipisah agar bisa di-mock di tes)
    public function kirimKeSnap(array $params): string
    {
        return Snap::getSnapToken($params);
    }

    /**
     * Status asli dari Midtrans (GET /v2/{order_id}/status).
     * null = belum ada transaksi (HTTP 404). Galat lain dilempar sebagai exception.
     */
    public function statusTransaksi(string $orderId): ?array
    {
        $this->pastikanTerkonfigurasi();

        try {
            $hasil = Transaction::status($orderId);
        } catch (\Exception $e) {
            if ((int) $e->getCode() === 404) {
                return null;
            }

            throw new RuntimeException('Gagal menghubungi Midtrans: ' . $e->getMessage(), 0, $e);
        }

        return json_decode(json_encode($hasil), true) ?: [];
    }

    // signature_key = SHA512(order_id + status_code + gross_amount + ServerKey)
    public function signatureValid(array $data): bool
    {
        $serverKey = (string) config('midtrans.server_key');

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $kolom) {
            if (! isset($data[$kolom]) || ! is_string($data[$kolom]) || $data[$kolom] === '') {
                return false;
            }
        }

        if ($serverKey === '') {
            return false;
        }

        $harapan = hash('sha512', $data['order_id'] . $data['status_code'] . $data['gross_amount'] . $serverKey);

        return hash_equals($harapan, strtolower($data['signature_key']));
    }

    // Ambil status asli dari Midtrans lalu terapkan ke pesanan
    public function sinkronkan(Pesanan $pesanan): string
    {
        $status = $this->statusTransaksi($pesanan->kode_pesanan);

        if ($status === null) {
            return self::HASIL_TIDAK_ADA;
        }

        return $this->terapkanStatus($pesanan, $status);
    }

    /**
     * Terapkan status Midtrans ke pesanan. Idempoten:
     * hanya pesanan 'menunggu pembayaran' yang bisa berubah, sisanya diabaikan.
     */
    public function terapkanStatus(Pesanan $pesanan, array $s): string
    {
        if (($s['order_id'] ?? null) !== $pesanan->kode_pesanan) {
            Log::warning('Midtrans: order_id tidak cocok', ['pesanan' => $pesanan->kode_pesanan, 'order_id' => $s['order_id'] ?? null]);

            return self::HASIL_DIABAIKAN;
        }

        if ((int) round((float) ($s['gross_amount'] ?? 0)) !== (int) $pesanan->total_harga) {
            Log::warning('Midtrans: nominal tidak cocok', ['pesanan' => $pesanan->kode_pesanan, 'gross_amount' => $s['gross_amount'] ?? null]);

            return self::HASIL_DIABAIKAN;
        }

        $status = $s['transaction_status'] ?? null;
        $fraud = $s['fraud_status'] ?? null;
        $lunas = $status === 'settlement' || ($status === 'capture' && in_array($fraud, [null, 'accept'], true));
        $gagal = in_array($status, ['expire', 'cancel', 'deny', 'failure'], true);

        return DB::transaction(function () use ($pesanan, $s, $status, $lunas, $gagal) {
            $p = Pesanan::lockForUpdate()->findOrFail($pesanan->id_pesanan);

            if ($lunas) {
                if ($p->status_pesanan === Pesanan::STATUS_MENUNGGU_PEMBAYARAN) {
                    $p->update(['status_pesanan' => Pesanan::STATUS_TERVERIFIKASI]);

                    Transaksi::updateOrCreate(
                        ['id_pesanan' => $p->id_pesanan],
                        [
                            'id_admin' => null, // otomatis oleh sistem, bukan admin
                            'tanggal_bayar' => $this->waktu($s['settlement_time'] ?? $s['transaction_time'] ?? null),
                            'metode_pembayaran' => Transaksi::METODE_MIDTRANS,
                            'jumlah_bayar' => $p->total_harga,
                            'bukti_bayar' => null,
                            'tanggal_verifikasi' => now(),
                            'id_transaksi_midtrans' => $s['transaction_id'] ?? null,
                            'tipe_pembayaran' => $s['payment_type'] ?? null,
                            'status_midtrans' => $status,
                            'respons_midtrans' => $s,
                        ]
                    );

                    return self::HASIL_LUNAS;
                }

                if (in_array($p->status_pesanan, [Pesanan::STATUS_TERVERIFIKASI, Pesanan::STATUS_SELESAI], true)) {
                    return self::HASIL_LUNAS; // notifikasi ganda
                }

                // Pesanan sudah batal tetapi uang masuk: jangan mengaktifkan ulang jadwal secara otomatis
                Log::error('Midtrans: pembayaran diterima untuk pesanan yang sudah batal. Perlu refund manual.', [
                    'pesanan' => $p->kode_pesanan,
                    'transaction_id' => $s['transaction_id'] ?? null,
                ]);

                return self::HASIL_DIABAIKAN;
            }

            if ($gagal) {
                if ($p->status_pesanan === Pesanan::STATUS_MENUNGGU_PEMBAYARAN) {
                    $p->update($status === 'expire'
                        ? ['status_pesanan' => Pesanan::STATUS_BATAL, 'alasan_batal' => 'kedaluwarsa']
                        : [
                            'status_pesanan' => Pesanan::STATUS_BATAL,
                            'alasan_batal' => 'ditolak',
                            'catatan_batal' => "Pembayaran tidak berhasil di Midtrans (status: {$status}).",
                        ]);
                    $p->detail()->update(['aktif' => false]); // jadwal dibuka kembali

                    return self::HASIL_BATAL;
                }

                return $p->status_pesanan === Pesanan::STATUS_BATAL ? self::HASIL_BATAL : self::HASIL_DIABAIKAN;
            }

            // pending, authorize, capture dengan fraud challenge: belum ada perubahan
            return self::HASIL_PENDING;
        });
    }

    // Upaya terbaik: hentikan transaksi pending di Midtrans saat pesanan dibatalkan di sistem kita
    public function kedaluwarsakan(string $orderId): void
    {
        if (! $this->terkonfigurasi()) {
            return;
        }

        try {
            Transaction::expire($orderId);
        } catch (\Throwable $e) {
            // 404 = belum ada transaksi; status lain (misalnya sudah expire) juga tidak masalah
            Log::info('Midtrans: expire diabaikan', ['order' => $orderId, 'pesan' => $e->getMessage()]);
        }
    }

    private function pastikanTerkonfigurasi(): void
    {
        if (! $this->terkonfigurasi()) {
            throw new RuntimeException('Midtrans belum dikonfigurasi. Isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY di .env.');
        }
    }

    private function waktu(?string $nilai): Carbon
    {
        return $nilai ? rescue(fn() => Carbon::parse($nilai), now(), false) : now();
    }
}
