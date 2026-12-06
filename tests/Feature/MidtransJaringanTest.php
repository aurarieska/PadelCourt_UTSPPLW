<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Services\MidtransService;
use Midtrans\Config;
use Midtrans\MT_Tests;
use Tests\Feature\Concerns\TestHelper;

/**
 * Jalur jaringan MidtransService yang ASLI (tanpa partialMock), termasuk konstruktornya.
 * Tidak ada pemanggilan internet: midtrans-php punya stub HTTP bawaan (Midtrans\MT_Tests).
 * Bila MT_Tests aktif, ApiRequestor/SnapApiRequestor mengembalikan $stubHttpResponse
 * dan mencatat permintaan terakhir di MT_Tests::$lastHttpRequest, tanpa menjalankan curl.
 */
class MidtransJaringanTest extends PadelTestCase
{
    use TestHelper;

    protected function setUp(): void
    {
        parent::setUp();

        if (! class_exists(MT_Tests::class)) {
            $berkas = base_path('vendor/midtrans/midtrans-php/tests/MT_Tests.php');
            if (! is_file($berkas)) {
                $this->markTestSkipped('Stub HTTP midtrans-php (tests/MT_Tests.php) tidak ada di vendor.');
            }
            require_once $berkas;
        }

        $this->aturKunciMidtransTes();
        MT_Tests::reset();
        MT_Tests::$stubHttp = true;
    }

    protected function tearDown(): void
    {
        if (class_exists(MT_Tests::class, false)) {
            MT_Tests::reset(); // jangan sampai stub terbawa ke tes lain
        }

        parent::tearDown();
    }

    private function balasan(array $isi): void
    {
        MT_Tests::$stubHttpResponse = json_encode($isi);
    }

    public function test_konstruktor_memasang_kunci_dari_config_dan_mode_sandbox(): void
    {
        app(MidtransService::class);

        $this->assertSame('SB-Mid-server-KUNCI-TES', Config::$serverKey);
        $this->assertSame('SB-Mid-client-KUNCI-TES', Config::$clientKey);
        $this->assertFalse(Config::$isProduction);
        $this->assertSame('https://api.sandbox.midtrans.com', Config::getBaseUrl());
    }

    public function test_bayar_memanggil_snap_api_asli_dan_menyimpan_token(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());
        $this->balasan(['token' => 'snap-token-asli', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-asli']);

        $this->actingAs($pelanggan)->postJson(route('pelanggan.pesanan.bayar', $pesanan))
            ->assertOk()->assertJson(['token' => 'snap-token-asli']);

        $this->assertSame('snap-token-asli', $pesanan->fresh()->snap_token);

        $permintaan = MT_Tests::$lastHttpRequest;
        $this->assertSame('https://app.sandbox.midtrans.com/snap/v1/transactions', $permintaan['url']);
        $this->assertSame('SB-Mid-server-KUNCI-TES', $permintaan['server_key']);
        $this->assertSame($pesanan->kode_pesanan, $permintaan['data_hash']['transaction_details']['order_id']);
        $this->assertSame(100000, $permintaan['data_hash']['transaction_details']['gross_amount']);
        $this->assertSame($pelanggan->email, $permintaan['data_hash']['customer_details']['email']);
        $this->assertSame(route('pelanggan.pesanan.cek', $pesanan), $permintaan['data_hash']['callbacks']['finish']);
    }

    public function test_webhook_mengambil_status_asli_dari_status_api_lalu_lunas(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $gross = number_format($pesanan->total_harga, 2, '.', '');
        $this->balasan([
            'status_code' => '200',
            'transaction_id' => 'trx-status-api',
            'order_id' => $pesanan->kode_pesanan,
            'gross_amount' => $gross,
            'payment_type' => 'gopay',
            'transaction_time' => now()->format('Y-m-d H:i:s'),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'settlement_time' => now()->format('Y-m-d H:i:s'),
        ]);

        $this->postJson(route('midtrans.notifikasi'), [
            'order_id' => $pesanan->kode_pesanan,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'signature_key' => $this->signature($pesanan->kode_pesanan, '200', $gross),
        ])->assertOk()->assertJson(['hasil' => 'lunas']);

        $this->assertSame("https://api.sandbox.midtrans.com/v2/{$pesanan->kode_pesanan}/status", MT_Tests::$lastHttpRequest['url']);
        $this->assertSame('SB-Mid-server-KUNCI-TES', MT_Tests::$lastHttpRequest['server_key']);
        $this->assertSame(Pesanan::STATUS_TERVERIFIKASI, $pesanan->fresh()->status_pesanan);
        $this->assertDatabaseHas('transaksi', [
            'id_pesanan' => $pesanan->id_pesanan,
            'id_transaksi_midtrans' => 'trx-status-api',
            'tipe_pembayaran' => 'gopay',
            'status_midtrans' => 'settlement',
        ]);
    }

    public function test_status_api_404_berarti_belum_ada_transaksi(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());
        $this->balasan(['status_code' => '404', 'status_message' => "Transaction doesn't exist."]);

        $this->assertNull(app(MidtransService::class)->statusTransaksi($pesanan->kode_pesanan));

        $this->actingAs($pelanggan)->get(route('pelanggan.pesanan.cek', $pesanan))
            ->assertSessionHas('galat', 'Belum ada pembayaran untuk pesanan ini. Klik "Bayar sekarang".');
        $this->assertSame(Pesanan::STATUS_MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan);
    }

    public function test_status_api_galat_server_membuat_webhook_dibalas_500(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $gross = number_format($pesanan->total_harga, 2, '.', '');
        $this->balasan(['status_code' => '500', 'status_message' => 'Internal server error']);

        try {
            app(MidtransService::class)->statusTransaksi($pesanan->kode_pesanan);
            $this->fail('Galat 500 dari Midtrans seharusnya dilempar sebagai exception.');
        } catch (\RuntimeException $e) {
            $this->assertStringStartsWith('Gagal menghubungi Midtrans', $e->getMessage());
        }

        $this->postJson(route('midtrans.notifikasi'), [
            'order_id' => $pesanan->kode_pesanan,
            'status_code' => '200',
            'gross_amount' => $gross,
            'signature_key' => $this->signature($pesanan->kode_pesanan, '200', $gross),
        ])->assertStatus(500);

        $this->assertSame(Pesanan::STATUS_MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan);
    }

    public function test_status_api_407_expire_membatalkan_pesanan(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $this->balasan([
            'status_code' => '407',
            'order_id' => $pesanan->kode_pesanan,
            'gross_amount' => number_format($pesanan->total_harga, 2, '.', ''),
            'transaction_status' => 'expire',
        ]);

        $this->assertSame(MidtransService::HASIL_BATAL, app(MidtransService::class)->sinkronkan($pesanan));
        $this->assertSame('kedaluwarsa', $pesanan->fresh()->alasan_batal);
    }

    public function test_scheduler_menghentikan_transaksi_lewat_endpoint_expire_midtrans(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $pesanan->update(['snap_token' => 'tok', 'batas_bayar' => now()->subMinutes(10)]);
        // Status API: masih pending dan sudah lewat masa tenggang -> dibatalkan lalu di-expire di Midtrans
        $this->balasan([
            'status_code' => '201',
            'order_id' => $pesanan->kode_pesanan,
            'gross_amount' => number_format($pesanan->total_harga, 2, '.', ''),
            'transaction_status' => 'pending',
        ]);

        $this->artisan('pesanan:batalkan-kedaluwarsa')->assertExitCode(0);

        $this->assertSame(Pesanan::STATUS_BATAL, $pesanan->fresh()->status_pesanan);
        $this->assertSame("https://api.sandbox.midtrans.com/v2/{$pesanan->kode_pesanan}/expire", MT_Tests::$lastHttpRequest['url']);
    }

    public function test_kedaluwarsakan_aman_bila_transaksi_tidak_ada_di_midtrans(): void
    {
        $this->balasan(['status_code' => '404', 'status_message' => 'not found']);

        app(MidtransService::class)->kedaluwarsakan('PCTIDAKADA');

        $this->assertSame('https://api.sandbox.midtrans.com/v2/PCTIDAKADA/expire', MT_Tests::$lastHttpRequest['url']);
    }
}
