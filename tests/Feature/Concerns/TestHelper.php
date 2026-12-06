<?php

namespace Tests\Feature\Concerns;

use App\Models\DetailPesanan;
use App\Models\Lapangan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Transaksi;
use App\Services\MidtransService;
use Illuminate\Support\Str;
use Mockery\MockInterface;

/**
 * Bantuan tes untuk Midtrans dan Reschedule.
 * Dipakai bersama PadelTestCase (method buatPengguna/buatLapangan ada di sana).
 */
trait TestHelper
{
    protected function aturKunciMidtransTes(): void
    {
        config([
            'midtrans.server_key' => 'SB-Mid-server-KUNCI-TES',
            'midtrans.client_key' => 'SB-Mid-client-KUNCI-TES',
        ]);
    }

    /**
     * Mock hanya pemanggilan jaringan ke Midtrans; logika terapkanStatus() tetap yang asli.
     * $status: array status Midtrans, null = 404 (belum ada transaksi), atau \Throwable untuk galat jaringan.
     *
     * Catatan: partialMock TIDAK menjalankan konstruktor MidtransService. Konstruktor dan
     * pemanggilan jaringan yang asli diuji di MidtransJaringanTest (stub HTTP bawaan midtrans-php).
     *
     * Semua harapan dipasang byDefault(), jadi tes boleh menimpanya, misalnya:
     *   $this->mockMidtrans(...)->shouldReceive('kedaluwarsakan')->once()->with($kode);
     */
    protected function mockMidtrans(array|\Throwable|null $status = null, ?callable $tangkapParams = null): MockInterface
    {
        return $this->partialMock(MidtransService::class, function ($mock) use ($status, $tangkapParams) {
            $mock->shouldReceive('kirimKeSnap')->andReturnUsing(function (array $params) use ($tangkapParams) {
                if ($tangkapParams) {
                    $tangkapParams($params);
                }

                return 'token-tes-' . Str::random(6);
            })->byDefault();

            if ($status instanceof \Throwable) {
                $mock->shouldReceive('statusTransaksi')->andThrow($status)->byDefault();
            } else {
                $mock->shouldReceive('statusTransaksi')->andReturn($status)->byDefault();
            }

            $mock->shouldReceive('kedaluwarsakan')->andReturnNull()->byDefault();
        });
    }

    /**
     * Bentuk data mengikuti respons Status API Midtrans (semua angka dikirim sebagai string).
     * status_code tidak dibaca aplikasi dari Status API, tetapi tetap diisi sesuai kode Midtrans.
     */
    protected function statusMidtrans(Pesanan $pesanan, string $status, array $tambahan = []): array
    {
        $kode = match ($status) {
            'pending' => '201',
            'deny' => '202',
            'expire' => '407',
            default => '200', // settlement, capture, cancel
        };

        return $tambahan + [
            'order_id' => $pesanan->kode_pesanan,
            'transaction_status' => $status,
            'fraud_status' => 'accept',
            'status_code' => $kode,
            'gross_amount' => number_format($pesanan->total_harga, 2, '.', ''),
            'payment_type' => 'qris',
            'transaction_id' => (string) Str::uuid(),
            'transaction_time' => now()->format('Y-m-d H:i:s'),
            'settlement_time' => now()->format('Y-m-d H:i:s'),
        ];
    }

    protected function signature(string $orderId, string $statusCode, string $grossAmount): string
    {
        return hash('sha512', $orderId . $statusCode . $grossAmount . config('midtrans.server_key'));
    }

    /**
     * Pesanan daring dibuat langsung (tanpa lewat keranjang) supaya tanggal bebas diatur.
     * Bentuk datanya meniru hasil alur asli:
     * - lunas/selesai : snap_token terisi + Transaksi Midtrans lengkap (seperti hasil terapkanStatus())
     * - batal         : alasan_batal terisi dan sesi aktif=false (seperti hasil batal() pelanggan)
     * - menunggu      : belum punya snap_token dan Transaksi
     * $sesi = [['2026-12-10', '10:00'], ...]
     */
    protected function buatPesananLunas(Pengguna $pelanggan, Lapangan $lapangan, array $sesi, string $status = Pesanan::STATUS_TERVERIFIKASI): Pesanan
    {
        $lunas = in_array($status, [Pesanan::STATUS_TERVERIFIKASI, Pesanan::STATUS_SELESAI], true);

        $pesanan = Pesanan::create([
            'kode_pesanan' => 'PC' . strtoupper(Str::random(8)),
            'id_pengguna' => $pelanggan->id_pengguna,
            'nama_pemesan' => $pelanggan->nama_pengguna,
            'no_telepon_pemesan' => $pelanggan->no_telepon,
            'jenis_pesanan' => 'daring',
            'tanggal_pesan' => now(),
            'batas_bayar' => now()->addMinutes((int) config('midtrans.batas_bayar_menit', 30)),
            'total_harga' => $lapangan->harga_per_sesi * count($sesi),
            'status_pesanan' => $status,
            'alasan_batal' => $status === Pesanan::STATUS_BATAL ? 'pelanggan' : null,
            'snap_token' => $lunas ? 'token-tes-' . Str::random(6) : null,
        ]);

        foreach ($sesi as [$tanggal, $jam]) {
            DetailPesanan::create([
                'id_pesanan' => $pesanan->id_pesanan,
                'id_lapangan' => $lapangan->id_lapangan,
                'tanggal_main' => $tanggal,
                'jam_mulai' => $jam . ':00',
                'harga_satuan' => $lapangan->harga_per_sesi,
                'aktif' => $status !== Pesanan::STATUS_BATAL,
            ]);
        }

        if ($lunas) {
            Transaksi::create([
                'id_pesanan' => $pesanan->id_pesanan,
                'id_admin' => null,
                'tanggal_bayar' => now(),
                'metode_pembayaran' => Transaksi::METODE_MIDTRANS,
                'jumlah_bayar' => $pesanan->total_harga,
                'bukti_bayar' => null,
                'tanggal_verifikasi' => now(),
                'id_transaksi_midtrans' => (string) Str::uuid(),
                'tipe_pembayaran' => 'qris',
                'status_midtrans' => 'settlement',
                'respons_midtrans' => ['order_id' => $pesanan->kode_pesanan, 'transaction_status' => 'settlement'],
            ]);
        }

        return $pesanan->fresh();
    }

    protected function hariKe(int $n): string
    {
        return today()->addDays($n)->toDateString();
    }
}
