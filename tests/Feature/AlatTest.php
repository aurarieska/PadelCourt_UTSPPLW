<?php

namespace Tests\Feature;

use App\Models\Alat;

class AlatTest extends PadelTestCase
{
    private function buatAlat(int $stok = 10): Alat
    {
        return Alat::create(['nama_alat' => 'Bola Tes', 'harga' => 5000, 'stok' => $stok]);
    }

    public function test_penjualan_mengurangi_stok(): void
    {
        $alat = $this->buatAlat(10);

        $this->actingAs($this->buatPengguna('admin'))->post(route('admin.penjualan.store'), [
            'items' => [['id_alat' => $alat->id_alat, 'jumlah' => 3]],
        ])->assertRedirect();

        $this->assertSame(7, $alat->fresh()->stok);
        $this->assertDatabaseHas('penjualan', ['total_harga' => 15000]);
        $this->assertDatabaseCount('detail_penjualan', 1);
    }

    public function test_penjualan_melebihi_stok_ditolak_dan_stok_tidak_berubah(): void
    {
        $alat = $this->buatAlat(10);

        $this->actingAs($this->buatPengguna('admin'))->post(route('admin.penjualan.store'), [
            'items' => [['id_alat' => $alat->id_alat, 'jumlah' => 20]],
        ])->assertSessionHasErrors('items');

        $this->assertSame(10, $alat->fresh()->stok);
        $this->assertDatabaseCount('penjualan', 0);
    }

    public function test_restock_menambah_stok(): void
    {
        $alat = $this->buatAlat(10);

        $this->actingAs($this->buatPengguna('admin'))->post(route('admin.restock.store'), [
            'id_alat' => $alat->id_alat,
            'jumlah' => 5,
            'catatan' => 'Pemasok A',
        ])->assertRedirect(route('admin.restock.index'));

        $this->assertSame(15, $alat->fresh()->stok);
        $this->assertDatabaseHas('restock', ['id_alat' => $alat->id_alat, 'jumlah' => 5]);
    }

    public function test_alat_dengan_riwayat_tidak_dapat_dihapus(): void
    {
        $alat = $this->buatAlat(10);
        $admin = $this->buatPengguna('admin');

        $this->actingAs($admin)->post(route('admin.penjualan.store'), [
            'items' => [['id_alat' => $alat->id_alat, 'jumlah' => 1]],
        ]);

        $this->actingAs($admin)->delete(route('admin.alat.destroy', $alat))->assertSessionHas('galat');
        $this->assertDatabaseHas('alat', ['id_alat' => $alat->id_alat]);
    }

    public function test_pelanggan_tidak_dapat_mengakses_penjualan(): void
    {
        $this->actingAs($this->buatPengguna('pelanggan'))
            ->get(route('admin.penjualan.index'))
            ->assertForbidden();
    }
}
