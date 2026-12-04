<?php

namespace Tests\Feature;

use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dasar semua tes. RefreshDatabase MENGHAPUS seluruh tabel, jadi tes dihentikan
 * bila database yang dipakai bukan database tes (namanya harus mengandung "test").
 */
abstract class PadelTestCase extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $koneksi = config('database.default');
        $nama = (string) config("database.connections.{$koneksi}.database");

        if (! str_contains(strtolower($nama), 'test')) {
            throw new \RuntimeException(
                "Tes dihentikan: database '{$nama}' bukan database tes. Atur DB_DATABASE pada phpunit.xml ke padelcourt_test."
            );
        }
    }

    protected function buatPengguna(string $role = 'pelanggan'): Pengguna
    {
        static $n = 0;
        $n++;

        return Pengguna::create([
            'nama_pengguna' => "Pengguna {$n}",
            'email' => "user{$n}@test.com",
            'password' => 'password123',
            'no_telepon' => '08120000' . str_pad((string) $n, 4, '0', STR_PAD_LEFT),
            'id_role' => Role::where('nama_role', $role)->value('id_role'),
        ]);
    }

    protected function buatLapangan(array $data = []): Lapangan
    {
        return Lapangan::create($data + [
            'nama_lapangan' => 'Lapangan Tes',
            'id_jenis' => JenisLapangan::query()->value('id_jenis'),
            'harga_per_sesi' => 100000,
            'status_lapangan' => 'aktif',
        ]);
    }

    protected function tanggalBesok(): string
    {
        return now()->addDay()->toDateString();
    }

    /** Pelanggan memasukkan satu sesi ke keranjang lalu checkout; mengembalikan pesanan yang terbentuk. */
    protected function pesanSesi(Pengguna $pelanggan, Lapangan $lapangan, string $jam = '10:00'): Pesanan
    {
        $this->actingAs($pelanggan)->post(route('pelanggan.keranjang.store'), [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $this->tanggalBesok(),
            'jam_mulai' => $jam,
        ]);

        $this->actingAs($pelanggan)->post(route('pelanggan.checkout'));

        return Pesanan::where('id_pengguna', $pelanggan->id_pengguna)->latest('id_pesanan')->firstOrFail();
    }
}
