<?php

namespace Tests\Feature;

use App\Models\Alat;
use Tests\Feature\Concerns\TestHelper;

// Daftar alat yang dijual pada halaman detail pesanan admin
class PesananAlatTest extends PadelTestCase
{
    use TestHelper;

    public function test_detail_pesanan_menampilkan_alat_yang_dijual(): void
    {
        $admin = $this->buatPengguna('admin');
        $lapangan = $this->buatLapangan();
        $pesanan = $this->buatPesananLunas($this->buatPengguna(), $lapangan, [[$this->hariKe(2), '10:00']]);
        $lain = $this->buatPesananLunas($this->buatPengguna(), $lapangan, [[$this->hariKe(2), '11:00']]);

        $bola = Alat::create(['nama_alat' => 'Bola Padel Uji', 'harga' => 50000, 'stok' => 20]);
        $raket = Alat::create(['nama_alat' => 'Raket Sewa Uji', 'harga' => 75000, 'stok' => 5]);
        $grip = Alat::create(['nama_alat' => 'Grip Pesanan Lain', 'harga' => 10000, 'stok' => 5]);

        // Dua transaksi penjualan untuk pesanan ini, satu untuk pesanan lain
        $this->actingAs($admin)->post(route('admin.penjualan.store'), [
            'kode_pesanan' => $pesanan->kode_pesanan,
            'items' => [['id_alat' => $bola->id_alat, 'jumlah' => 2]],
        ]);
        $this->actingAs($admin)->post(route('admin.penjualan.store'), [
            'kode_pesanan' => $pesanan->kode_pesanan,
            'items' => [['id_alat' => $raket->id_alat, 'jumlah' => 1]],
        ]);
        $this->actingAs($admin)->post(route('admin.penjualan.store'), [
            'kode_pesanan' => $lain->kode_pesanan,
            'items' => [['id_alat' => $grip->id_alat, 'jumlah' => 1]],
        ]);

        $this->actingAs($admin)->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Alat yang Dijual')
            ->assertSee('2 transaksi')
            ->assertSee('Bola Padel Uji')->assertSee('Rp100.000')        // 2 x 50.000
            ->assertSee('Raket Sewa Uji')->assertSee('Rp75.000')
            ->assertSee('Rp175.000')                                    // total alat
            ->assertSee('Rp275.000')                                    // lapangan 100.000 + alat 175.000
            ->assertDontSee('Grip Pesanan Lain');                       // milik pesanan lain
    }

    public function test_pesanan_lunas_tanpa_penjualan_menampilkan_pesan_kosong(): void
    {
        $pesanan = $this->buatPesananLunas($this->buatPengguna(), $this->buatLapangan(), [[$this->hariKe(2), '10:00']]);

        $this->actingAs($this->buatPengguna('admin'))->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Alat yang Dijual')
            ->assertSee('Belum ada alat yang dijual untuk pesanan ini.');
    }

    public function test_pesanan_belum_dibayar_tanpa_penjualan_tidak_menampilkan_bagian_alat(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());

        $this->actingAs($this->buatPengguna('admin'))->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertDontSee('Alat yang Dijual');
    }
}
