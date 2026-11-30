<?php

namespace Tests\Feature;

use App\Models\Pesanan;

class WalkInTest extends PadelTestCase
{
    private function dataWalkIn(int $idLapangan, string $jam = '10:00'): array
    {
        return [
            'nama_pemesan' => 'Tamu Walk In',
            'no_telepon_pemesan' => '081234567890',
            'metode_pembayaran' => 'tunai',
            'items' => [[
                'id_lapangan' => $idLapangan,
                'tanggal' => $this->tanggalBesok(),
                'jam_mulai' => $jam,
            ]],
        ];
    }

    public function test_walkin_tercatat_lunas_dan_mencatat_admin_sebagai_pelaku(): void
    {
        $admin = $this->buatPengguna('admin');
        $lapangan = $this->buatLapangan();

        $this->actingAs($admin)->post(route('admin.walkin.store'), $this->dataWalkIn($lapangan->id_lapangan))
            ->assertRedirect();

        $pesanan = Pesanan::where('jenis_pesanan', 'walk-in')->firstOrFail();

        $this->assertSame('terverifikasi', $pesanan->status_pesanan);
        $this->assertNull($pesanan->id_pengguna);
        $this->assertStringStartsWith('CRT-', $pesanan->kode_pesanan);
        $this->assertSame($admin->id_pengguna, $pesanan->transaksi->id_admin);
        $this->assertSame('tunai', $pesanan->transaksi->metode_pembayaran);
    }

    public function test_walkin_pada_sesi_yang_sudah_dipesan_ditolak(): void
    {
        $lapangan = $this->buatLapangan();
        $this->pesanSesi($this->buatPengguna(), $lapangan, '10:00');

        $this->actingAs($this->buatPengguna('admin'))
            ->post(route('admin.walkin.store'), $this->dataWalkIn($lapangan->id_lapangan, '10:00'))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('pesanan', 1); // hanya pesanan daring
    }

    public function test_pelanggan_tidak_dapat_membuka_walkin(): void
    {
        $this->actingAs($this->buatPengguna('pelanggan'))
            ->get(route('admin.walkin.create'))
            ->assertForbidden();
    }
}
