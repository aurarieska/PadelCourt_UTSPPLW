<?php

namespace Tests\Feature;

use App\Models\Alat;
use Illuminate\Support\Carbon;

// Kelola Stok: kartu stok gabungan restock (masuk) dan penjualan (keluar)
class KelolaStokTest extends PadelTestCase
{
    private function siapkanRiwayat(): array
    {
        $admin = $this->buatPengguna('admin');
        $bola = Alat::create(['nama_alat' => 'Bola Uji Stok', 'harga' => 50000, 'stok' => 10]);
        $raket = Alat::create(['nama_alat' => 'Raket Uji Stok', 'harga' => 75000, 'stok' => 4]);

        Carbon::setTestNow('2026-12-01 09:00:00');
        $this->actingAs($admin)->post(route('admin.restock.store'), ['id_alat' => $bola->id_alat, 'jumlah' => 5, 'catatan' => 'Pemasok A']); // 10 -> 15
        Carbon::setTestNow('2026-12-02 10:00:00');
        $this->actingAs($admin)->post(route('admin.penjualan.store'), ['items' => [
            ['id_alat' => $bola->id_alat, 'jumlah' => 3],                                                                    // 15 -> 12
            ['id_alat' => $raket->id_alat, 'jumlah' => 1],                                                                   // 4 -> 3
        ]]);
        Carbon::setTestNow('2026-12-03 11:00:00');
        $this->actingAs($admin)->post(route('admin.penjualan.store'), ['items' => [['id_alat' => $bola->id_alat, 'jumlah' => 2]]]); // 12 -> 10
        Carbon::setTestNow();

        return [$admin, $bola, $raket];
    }

    public function test_kartu_stok_menggabungkan_masuk_dan_keluar_dengan_stok_setelah_transaksi(): void
    {
        [$admin, $bola] = $this->siapkanRiwayat();

        $respons = $this->actingAs($admin)->get(route('admin.restock.index'))->assertOk()
            ->assertSee('Kelola Stok')->assertSee('Stok Masuk')->assertSee('Stok Keluar')->assertSee('Stok Saat Ini')
            ->assertSee('Restock · Pemasok A')
            ->assertSee('Penjualan #' . \App\Models\Penjualan::min('id_penjualan'));

        // Urutan terbaru dulu: [jenis, masuk, keluar, stok setelah]
        $baris = collect($respons->viewData('mutasi')->items())
            ->where('id_alat', $bola->id_alat)
            ->map(fn($m) => [$m->jenis, (int) $m->stok_masuk, (int) $m->stok_keluar, (int) $m->stok_setelah])
            ->values()->all();

        $this->assertSame([
            ['keluar', 0, 2, 10],
            ['keluar', 0, 3, 12],
            ['masuk', 5, 0, 15],
        ], $baris);
        $this->assertSame(10, $bola->fresh()->stok); // baris teratas = stok sekarang
    }

    public function test_filter_alat_dan_jenis_tidak_mengubah_angka_stok(): void
    {
        [$admin, $bola, $raket] = $this->siapkanRiwayat();

        $raketSaja = $this->actingAs($admin)->get(route('admin.restock.index', ['alat' => $raket->id_alat]))->assertOk()->viewData('mutasi');
        $this->assertSame(1, $raketSaja->total());
        $this->assertSame(3, (int) $raketSaja->items()[0]->stok_setelah);

        $keluarBola = $this->actingAs($admin)->get(route('admin.restock.index', ['alat' => $bola->id_alat, 'jenis' => 'keluar']))->viewData('mutasi');
        $this->assertSame([10, 12], collect($keluarBola->items())->map(fn($m) => (int) $m->stok_setelah)->all());

        $masuk = $this->actingAs($admin)->get(route('admin.restock.index', ['jenis' => 'masuk']))->viewData('mutasi');
        $this->assertSame(['masuk'], collect($masuk->items())->pluck('jenis')->unique()->values()->all());
    }

    public function test_tambah_stok_tetap_menambah_stok_dan_menu_berganti_nama(): void
    {
        $admin = $this->buatPengguna('admin');
        $alat = Alat::create(['nama_alat' => 'Grip Uji', 'harga' => 10000, 'stok' => 2]);

        $this->actingAs($admin)->get(route('admin.restock.create', ['alat' => $alat->id_alat]))->assertOk()
            ->assertSee('Tambah Stok')
            ->assertSee('<option value="' . $alat->id_alat . '" selected', false);

        $this->actingAs($admin)->post(route('admin.restock.store'), ['id_alat' => $alat->id_alat, 'jumlah' => 8])
            ->assertRedirect(route('admin.restock.index'))->assertSessionHas('sukses', 'Stok berhasil ditambahkan.');
        $this->assertSame(10, $alat->fresh()->stok);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('Kelola Stok');
    }

    public function test_riwayat_kosong_dan_akses_pelanggan_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('admin'))->get(route('admin.restock.index'))->assertOk()->assertSee('Belum ada riwayat stok.');
        $this->actingAs($this->buatPengguna())->get(route('admin.restock.index'))->assertForbidden();
    }
}
