<?php

namespace Tests\Feature;

use App\Models\Keranjang;
use App\Models\Pesanan;
use Tests\Feature\Concerns\TestHelper;

class PemesananTest extends PadelTestCase
{
    use TestHelper;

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

    // ===== Midtrans =====
    // Tes pembayaran ada di tests/Feature/MidtransTest.php.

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

    public function test_pelanggan_menghapus_sesi_keranjang_miliknya_saja(): void
    {
        $pemilik = $this->buatPengguna();
        $lapangan = $this->buatLapangan();
        $this->actingAs($pemilik)->post(route('pelanggan.keranjang.store'), [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $this->tanggalBesok(),
            'jam_mulai' => '10:00',
        ])->assertSessionHas('sukses');
        $item = Keranjang::where('id_pengguna', $pemilik->id_pengguna)->firstOrFail();

        $this->actingAs($this->buatPengguna())->delete(route('pelanggan.keranjang.destroy', $item))->assertForbidden();
        $this->assertDatabaseHas('keranjang', ['id_keranjang' => $item->id_keranjang]);

        $this->actingAs($pemilik)->delete(route('pelanggan.keranjang.destroy', $item))->assertSessionHas('sukses');
        $this->assertDatabaseMissing('keranjang', ['id_keranjang' => $item->id_keranjang]);
    }

    public function test_admin_menandai_selesai_hanya_setelah_seluruh_sesi_berakhir(): void
    {
        $admin = $this->buatPengguna('admin');
        $pelanggan = $this->buatPengguna();
        $lapangan = $this->buatLapangan();

        // Sesi masih akan datang: ditolak
        $nanti = $this->buatPesananLunas($pelanggan, $lapangan, [[$this->hariKe(2), '10:00']]);
        $this->actingAs($admin)->patch(route('admin.pesanan.selesai', $nanti))
            ->assertSessionHas('galat', 'Pesanan baru dapat ditandai selesai setelah waktu bermain seluruh sesi berakhir.');
        $this->assertSame(Pesanan::STATUS_TERVERIFIKASI, $nanti->fresh()->status_pesanan);

        // Belum lunas: ditolak
        $belumBayar = $this->buatPesananLunas($pelanggan, $lapangan, [[$this->hariKe(-1), '10:00']], Pesanan::STATUS_MENUNGGU_PEMBAYARAN);
        $this->actingAs($admin)->patch(route('admin.pesanan.selesai', $belumBayar))
            ->assertSessionHas('galat', 'Hanya pesanan berstatus terverifikasi yang dapat ditandai selesai.');

        // Sesi sudah lewat dan lunas: berhasil
        $lewat = $this->buatPesananLunas($pelanggan, $lapangan, [[$this->hariKe(-1), '11:00']]);
        $this->actingAs($admin)->patch(route('admin.pesanan.selesai', $lewat))
            ->assertRedirect(route('admin.pesanan.show', $lewat))
            ->assertSessionHas('sukses');
        $this->assertSame(Pesanan::STATUS_SELESAI, $lewat->fresh()->status_pesanan);
    }
}
