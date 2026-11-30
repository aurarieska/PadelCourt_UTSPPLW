<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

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

    public function test_alur_bukti_bayar_hingga_disetujui_admin(): void
    {
        Storage::fake('public');
        $pelanggan = $this->buatPengguna();
        $admin = $this->buatPengguna('admin');
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());

        $this->actingAs($pelanggan)->post(route('pelanggan.pesanan.bayar', $pesanan), [
            'bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHas('sukses');

        $this->assertSame('menunggu verifikasi', $pesanan->fresh()->status_pesanan);
        $this->assertDatabaseHas('transaksi', ['id_pesanan' => $pesanan->id_pesanan, 'metode_pembayaran' => 'QRIS']);

        $this->actingAs($admin)->patch(route('admin.verifikasi.setujui', $pesanan))->assertSessionHas('sukses');

        $this->assertSame('terverifikasi', $pesanan->fresh()->status_pesanan);
        $this->assertSame($admin->id_pengguna, $pesanan->fresh()->transaksi->id_admin);
    }

    public function test_penolakan_wajib_beralasan_dan_membuka_kembali_jadwal(): void
    {
        Storage::fake('public');
        $pelanggan = $this->buatPengguna();
        $admin = $this->buatPengguna('admin');
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());

        $this->actingAs($pelanggan)->post(route('pelanggan.pesanan.bayar', $pesanan), [
            'bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ]);

        $this->actingAs($admin)->patch(route('admin.verifikasi.tolak', $pesanan), [])
            ->assertSessionHasErrors('catatan_batal');

        $this->actingAs($admin)->patch(route('admin.verifikasi.tolak', $pesanan), [
            'catatan_batal' => 'Bukti tidak jelas',
        ]);

        $pesanan->refresh();
        $this->assertSame('batal', $pesanan->status_pesanan);
        $this->assertSame('ditolak', $pesanan->alasan_batal);
        $this->assertFalse((bool) $pesanan->detail()->first()->aktif);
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
