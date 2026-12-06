<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use Tests\Feature\Concerns\TestHelper;

class JadwalTest extends PadelTestCase
{
    use TestHelper;

    private function bukaJadwal(array $filter = [])
    {
        return $this->actingAs($this->buatPengguna('admin'))->get(route('admin.jadwal.index', $filter));
    }

    public function test_jadwal_menampilkan_sesi_terisi_dan_kosong_untuk_lapangan_terpilih(): void
    {
        $lapA = $this->buatLapangan(['nama_lapangan' => 'Lapangan Alfa']);
        $lapB = $this->buatLapangan(['nama_lapangan' => 'Lapangan Beta']);
        $tanggal = $this->hariKe(2);

        $lunasA = $this->buatPesananLunas($this->buatPengguna(), $lapA, [[$tanggal, '10:00']]);
        $batalA = $this->buatPesananLunas($this->buatPengguna(), $lapA, [[$tanggal, '12:00']], Pesanan::STATUS_BATAL);
        $lunasB = $this->buatPesananLunas($this->buatPengguna(), $lapB, [[$tanggal, '15:00']]);

        $respons = $this->bukaJadwal(['tanggal' => $tanggal, 'lapangan' => $lapA->id_lapangan])->assertOk();

        $respons->assertSee($lunasA->nama_pemesan)->assertSee($lunasA->kode_pesanan)->assertSee('Lunas')
            ->assertDontSee($batalA->kode_pesanan)   // sesi aktif=false tampil sebagai Kosong
            ->assertDontSee($lunasB->kode_pesanan)   // pesanan lapangan lain tidak ikut
            ->assertSee('1 dari 14 sesi terisi')
            ->assertSee('Menunggu Pembayaran');      // legenda

        // 14 baris jam, 1 terisi -> 13 "Kosong" di tabel + 1 di legenda
        $this->assertSame(14, substr_count($respons->getContent(), '>Kosong<'));
        $respons->assertSeeInOrder(['08:00', '09:00', '20:00', '21:00']);

        // Ganti filter lapangan
        $this->bukaJadwal(['tanggal' => $tanggal, 'lapangan' => $lapB->id_lapangan])
            ->assertOk()->assertSee($lunasB->kode_pesanan)->assertDontSee($lunasA->kode_pesanan);
    }

    public function test_pesanan_walkin_ikut_tampil(): void
    {
        $admin = $this->buatPengguna('admin');
        $lapangan = $this->buatLapangan();
        $tanggal = $this->hariKe(2);

        $this->actingAs($admin)->post(route('admin.walkin.store'), [
            'nama_pemesan' => 'Tamu Walkin Jadwal',
            'no_telepon_pemesan' => '081234567890',
            'metode_pembayaran' => 'tunai',
            'items' => [['id_lapangan' => $lapangan->id_lapangan, 'tanggal' => $tanggal, 'jam_mulai' => '08:00']],
        ]);

        $this->actingAs($admin)->get(route('admin.jadwal.index', ['tanggal' => $tanggal, 'lapangan' => $lapangan->id_lapangan]))
            ->assertOk()->assertSee('Tamu Walkin Jadwal')->assertSee('Walk-in')->assertSee('CRT-');
    }

    public function test_default_lapangan_aktif_pertama_dan_lapangan_nonaktif_tidak_bisa_dipilih(): void
    {
        $tutup = $this->buatLapangan(['nama_lapangan' => 'Lapangan Tutup', 'status_lapangan' => 'nonaktif']);
        $pertama = $this->buatLapangan(['nama_lapangan' => 'Lapangan Pertama']);
        $this->buatLapangan(['nama_lapangan' => 'Lapangan Kedua']);

        // Tanpa filter -> lapangan aktif pertama terpilih
        $this->bukaJadwal()->assertOk()
            ->assertSee('<option value="' . $pertama->id_lapangan . '" selected', false)
            ->assertSee('Lapangan Kedua')            // ada di pilihan
            ->assertDontSee('Lapangan Tutup');       // nonaktif tidak ada di pilihan

        // Lapangan nonaktif / tidak ada lewat URL -> kembali ke lapangan aktif pertama
        foreach ([$tutup->id_lapangan, 999999, 'abc'] as $nilai) {
            $this->bukaJadwal(['lapangan' => $nilai])->assertOk()
                ->assertSee('<option value="' . $pertama->id_lapangan . '" selected', false);
        }
    }

    public function test_tanggal_default_hari_ini_dan_tanggal_tidak_valid_diabaikan(): void
    {
        $this->buatLapangan();

        $this->bukaJadwal()->assertOk()->assertSee('value="' . today()->toDateString() . '"', false);
        $this->bukaJadwal(['tanggal' => 'bukan-tanggal'])->assertOk()->assertSee('value="' . today()->toDateString() . '"', false);
    }

    public function test_navigasi_hari_mempertahankan_filter_lapangan(): void
    {
        $lapangan = $this->buatLapangan();
        $this->buatLapangan(['nama_lapangan' => 'Lapangan Lain']);
        $tanggal = $this->hariKe(3);

        $this->bukaJadwal(['tanggal' => $tanggal, 'lapangan' => $lapangan->id_lapangan])->assertOk()
            ->assertSee(route('admin.jadwal.index', ['tanggal' => $this->hariKe(2), 'lapangan' => $lapangan->id_lapangan]))
            ->assertSee(route('admin.jadwal.index', ['tanggal' => $this->hariKe(4), 'lapangan' => $lapangan->id_lapangan]));
    }

    public function test_tanpa_lapangan_aktif_menampilkan_pesan(): void
    {
        $this->bukaJadwal()->assertOk()->assertSee('Belum ada lapangan berstatus aktif.');
    }

    public function test_hanya_admin_yang_bisa_membuka_jadwal(): void
    {
        $this->get(route('admin.jadwal.index'))->assertRedirect(route('login'));
        $this->actingAs($this->buatPengguna())->get(route('admin.jadwal.index'))->assertForbidden();
    }

    public function test_menu_jadwal_di_sidebar_mengarah_ke_halaman_jadwal(): void
    {
        $this->actingAs($this->buatPengguna('admin'))->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('href="' . route('admin.jadwal.index') . '"', false)
            ->assertSee('Kelola Reschedule')
            ->assertDontSee('Menunggu Verifikasi');
    }
}
