<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Services\MidtransService;

class PemesananTest extends PadelTestCase
{
    public function test_checkout_membuat_header_detail_dan_mengosongkan_keranjang(): void
    {
        $pelanggan = $this->buatPengguna();
        $lapangan = $this->buatLapangan();

        $pesanan = $this->pesanSesi($pelanggan, $lapangan);

        $this->assertSame('menunggu pembayaran', $pesanan->status_pesanan);
        $this->assertSame(100000, $pesanan->total_harga);
        $this->assertSame(1, $pesanan->detail()->count());
        $this->assertDatabaseMissing('keranjang', ['id_pengguna' => $pelanggan->id_pengguna]);
    }

    public function test_sesi_yang_sudah_dipesan_tidak_dapat_dipesan_lagi(): void
    {
        $lapangan = $this->buatLapangan();
        $this->pesanSesi($this->buatPengguna(), $lapangan, '10:00');

        $kedua = $this->buatPengguna();
        $this->actingAs($kedua)->post(route('pelanggan.keranjang.store'), [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $this->tanggalBesok(),
            'jam_mulai' => '10:00',
        ])->assertSessionHas('galat');

        $this->assertDatabaseMissing('keranjang', ['id_pengguna' => $kedua->id_pengguna]);
    }

    public function test_pelanggan_tidak_dapat_melihat_pesanan_milik_orang_lain(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());

        $this->actingAs($this->buatPengguna())
            ->get(route('pelanggan.pesanan.show', $pesanan))
            ->assertForbidden();
    }

    // Mock hanya dua pemanggilan ke Midtrans; logika sinkronkan() tetap yang asli.
    private function mockMidtrans(array $status = []): void
    {
        $this->partialMock(MidtransService::class, function ($mock) use ($status) {
            $mock->shouldReceive('buatSnapToken')->andReturn('token-tes');
            $mock->shouldReceive('statusTransaksi')->andReturn((object) $status);
        });
    }

    public function test_pembayaran_midtrans_membuat_token_lalu_lunas_otomatis(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());

        $this->mockMidtrans([
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'gross_amount' => '100000.00',
        ]);

        $this->actingAs($pelanggan)->postJson(route('pelanggan.pesanan.bayar', $pesanan))
            ->assertOk()
            ->assertJson(['token' => 'token-tes']);

        $this->assertSame('token-tes', $pesanan->fresh()->snap_token);
        $this->assertSame(Pesanan::STATUS_MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan);

        $this->actingAs($pelanggan)->get(route('pelanggan.pesanan.cek', $pesanan))
            ->assertSessionHas('sukses');

        $pesanan->refresh();
        $this->assertSame(Pesanan::STATUS_TERVERIFIKASI, $pesanan->status_pesanan);
        $this->assertDatabaseHas('transaksi', [
            'id_pesanan' => $pesanan->id_pesanan,
            'metode_pembayaran' => 'QRIS',
            'jumlah_bayar' => 100000,
            'id_admin' => null, // otomatis oleh sistem, bukan admin
        ]);
    }

    public function test_notifikasi_kedaluwarsa_membatalkan_pesanan_dan_membuka_jadwal(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());

        $this->mockMidtrans(['transaction_status' => 'expire', 'gross_amount' => '100000.00']);

        $this->postJson(route('midtrans.notifikasi'), ['order_id' => $pesanan->kode_pesanan])->assertOk();

        $pesanan->refresh();
        $this->assertSame(Pesanan::STATUS_BATAL, $pesanan->status_pesanan);
        $this->assertSame('kedaluwarsa', $pesanan->alasan_batal);
        $this->assertFalse((bool) $pesanan->detail()->first()->aktif);
        $this->assertDatabaseMissing('transaksi', ['id_pesanan' => $pesanan->id_pesanan]);
    }

    public function test_nominal_tidak_cocok_dari_midtrans_diabaikan(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());

        $this->mockMidtrans(['transaction_status' => 'settlement', 'fraud_status' => 'accept', 'gross_amount' => '1.00']);

        $this->postJson(route('midtrans.notifikasi'), ['order_id' => $pesanan->kode_pesanan])->assertOk();

        $this->assertSame(Pesanan::STATUS_MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan);
        $this->assertDatabaseMissing('transaksi', ['id_pesanan' => $pesanan->id_pesanan]);
    }

    public function test_pelanggan_lain_tidak_dapat_membayar_pesanan_orang(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());

        $this->mockMidtrans();

        $this->actingAs($this->buatPengguna())
            ->postJson(route('pelanggan.pesanan.bayar', $pesanan))
            ->assertForbidden();
    }

    public function test_pesanan_kedaluwarsa_dibatalkan_scheduler(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $pesanan->update(['batas_bayar' => now()->subMinute()]);

        $this->artisan('pesanan:batalkan-kedaluwarsa')->assertExitCode(0);

        $pesanan->refresh();
        $this->assertSame(Pesanan::STATUS_BATAL, $pesanan->status_pesanan);
        $this->assertSame('kedaluwarsa', $pesanan->alasan_batal);
        $this->assertFalse((bool) $pesanan->detail()->first()->aktif);
    }
}
