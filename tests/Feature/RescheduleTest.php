<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Pesanan;
use App\Models\Reschedule;
use Tests\Feature\Concerns\TestHelper;

// Aturan reschedule
class RescheduleTest extends PadelTestCase
{
    use TestHelper;

    private function ajukan($pelanggan, Pesanan $pesanan, array $pindah, string $alasan = 'Ada acara keluarga mendadak.')
    {
        $sesi = [];
        foreach ($pindah as $idDetail => [$tanggal, $jam]) {
            $sesi[$idDetail] = ['pindah' => '1', 'tanggal_baru' => $tanggal, 'jam_baru' => $jam];
        }

        return $this->actingAs($pelanggan)->post(route('pelanggan.reschedule.store', $pesanan), [
            'alasan' => $alasan,
            'sesi' => $sesi,
        ]);
    }

    private function detailPertama(Pesanan $pesanan): DetailPesanan
    {
        return $pesanan->detail()->orderBy('id_detail_pesanan')->first();
    }

    // ---------- Pengajuan ----------

    public function test_pelanggan_mengajukan_reschedule_dan_slot_lama_belum_berubah(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->buatPesananLunas($pelanggan, $this->buatLapangan(), [[$this->hariKe(2), '10:00']]);
        $d = $this->detailPertama($pesanan);

        $this->actingAs($pelanggan)->get(route('pelanggan.reschedule.create', $pesanan))->assertOk()->assertSee('Ajukan Reschedule');

        $this->ajukan($pelanggan, $pesanan, [$d->id_detail_pesanan => [$this->hariKe(3), '15:00']])
            ->assertRedirect(route('pelanggan.reschedule.index'))
            ->assertSessionHas('sukses');

        $r = Reschedule::with('detail')->firstOrFail();
        $this->assertSame('menunggu', $r->status);
        $this->assertSame($this->hariKe(2), $r->detail[0]->tanggal_lama);
        $this->assertSame('10:00:00', $r->detail[0]->jam_lama);
        $this->assertSame($this->hariKe(3), $r->detail[0]->tanggal_baru);
        $this->assertSame('15:00:00', $r->detail[0]->jam_baru);

        // C5: slot baru tidak dikunci; slot lama tetap milik pesanan
        $d->refresh();
        $this->assertSame($this->hariKe(2), $d->tanggal_main);
        $this->assertDatabaseMissing('detail_pesanan', ['tanggal_main' => $this->hariKe(3), 'jam_mulai' => '15:00:00']);
    }

    public function test_hanya_pesanan_terverifikasi_yang_bisa_reschedule(): void
    {
        $pelanggan = $this->buatPengguna();
        $lapangan = $this->buatLapangan();

        foreach ([Pesanan::STATUS_MENUNGGU_PEMBAYARAN, Pesanan::STATUS_SELESAI, Pesanan::STATUS_BATAL] as $i => $status) {
            $pesanan = $this->buatPesananLunas($pelanggan, $lapangan, [[$this->hariKe(2), sprintf('%02d:00', 9 + $i)]], $status);
            $d = $this->detailPertama($pesanan);

            $this->actingAs($pelanggan)->get(route('pelanggan.reschedule.create', $pesanan))
                ->assertRedirect(route('pelanggan.pesanan.show', $pesanan))->assertSessionHas('galat');

            $this->ajukan($pelanggan, $pesanan, [$d->id_detail_pesanan => [$this->hariKe(4), '18:00']])
                ->assertSessionHas('galat');
        }

        $this->assertDatabaseCount('reschedule', 0);
    }

    public function test_batas_h_minus_1(): void
    {
        $pelanggan = $this->buatPengguna();
        $lapangan = $this->buatLapangan();

        // Main hari ini: sudah lewat batas H-1
        $hariIni = $this->buatPesananLunas($pelanggan, $lapangan, [[$this->hariKe(0), '21:00']]);
        $this->ajukan($pelanggan, $hariIni, [$this->detailPertama($hariIni)->id_detail_pesanan => [$this->hariKe(3), '10:00']])
            ->assertSessionHas('galat');
        $this->assertDatabaseCount('reschedule', 0);

        // Main besok: masih boleh (hari ini < tanggal main)
        $besok = $this->buatPesananLunas($pelanggan, $lapangan, [[$this->hariKe(1), '10:00']]);
        $this->ajukan($pelanggan, $besok, [$this->detailPertama($besok)->id_detail_pesanan => [$this->hariKe(3), '11:00']])
            ->assertSessionHas('sukses');
        $this->assertDatabaseCount('reschedule', 1);
    }

    public function test_h_minus_1_dihitung_dari_sesi_paling_awal_yang_dipindah(): void
    {
        $pelanggan = $this->buatPengguna();
        $lapangan = $this->buatLapangan();
        $pesanan = $this->buatPesananLunas($pelanggan, $lapangan, [[$this->hariKe(0), '21:00'], [$this->hariKe(3), '10:00']]);
        [$hariIni, $nanti] = $pesanan->detail()->orderBy('tanggal_main')->get()->all();

        // Ikut memindah sesi hari ini -> ditolak
        $this->ajukan($pelanggan, $pesanan, [
            $hariIni->id_detail_pesanan => [$this->hariKe(4), '09:00'],
            $nanti->id_detail_pesanan => [$this->hariKe(4), '10:00'],
        ])->assertSessionHas('galat');

        // Hanya sesi H-3 -> boleh
        $this->ajukan($pelanggan, $pesanan, [$nanti->id_detail_pesanan => [$this->hariKe(4), '10:00']])
            ->assertSessionHas('sukses');
    }

    public function test_kuota_satu_kali_dan_yang_ditolak_tidak_menghabiskan_kuota(): void
    {
        $pelanggan = $this->buatPengguna();
        $admin = $this->buatPengguna('admin');
        $pesanan = $this->buatPesananLunas($pelanggan, $this->buatLapangan(), [[$this->hariKe(2), '10:00']]);
        $id = $this->detailPertama($pesanan)->id_detail_pesanan;

        $this->ajukan($pelanggan, $pesanan, [$id => [$this->hariKe(3), '10:00']])->assertSessionHas('sukses');
        // Masih menunggu -> tidak boleh mengajukan lagi
        $pesanKuota = 'Pesanan ini sudah pernah mengajukan reschedule. Kuota reschedule hanya 1 kali per pesanan.';
        $this->ajukan($pelanggan, $pesanan, [$id => [$this->hariKe(3), '11:00']])->assertSessionHas('galat', $pesanKuota);
        // Halaman form juga tertutup. Jalur ini hanya dijaga cek kuota di PHP (bukan index database)
        $this->actingAs($pelanggan)->get(route('pelanggan.reschedule.create', $pesanan))
            ->assertRedirect(route('pelanggan.pesanan.show', $pesanan))
            ->assertSessionHas('galat', $pesanKuota);

        // Ditolak -> boleh mengajukan lagi
        $this->actingAs($admin)->patch(route('admin.reschedule.tolak', Reschedule::first()), ['alasan_tolak' => 'Lapangan dirawat.']);
        $this->ajukan($pelanggan, $pesanan, [$id => [$this->hariKe(3), '12:00']])->assertSessionHas('sukses');

        // Disetujui -> kuota habis
        $kedua = Reschedule::where('status', 'menunggu')->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.reschedule.setujui', $kedua))->assertSessionHas('sukses');
        $this->ajukan($pelanggan, $pesanan, [$id => [$this->hariKe(4), '12:00']])->assertSessionHas('galat');

        $this->assertSame(1, Reschedule::where('id_pesanan', $pesanan->id_pesanan)->whereIn('status', ['menunggu', 'disetujui'])->count());
        $this->assertSame(2, Reschedule::count()); // 1 ditolak + 1 disetujui; percobaan yang ditolak sistem tidak tersimpan
    }

    public function test_slot_baru_yang_sudah_terisi_ditolak_saat_pengajuan(): void
    {
        $pelanggan = $this->buatPengguna();
        $lapangan = $this->buatLapangan();
        $pesanan = $this->buatPesananLunas($pelanggan, $lapangan, [[$this->hariKe(2), '10:00']]);
        $this->buatPesananLunas($this->buatPengguna(), $lapangan, [[$this->hariKe(3), '15:00']]);

        $this->ajukan($pelanggan, $pesanan, [$this->detailPertama($pesanan)->id_detail_pesanan => [$this->hariKe(3), '15:00']])
            ->assertSessionHas('galat');

        $this->assertDatabaseCount('reschedule', 0);
    }

    public function test_slot_baru_lewat_atau_sama_dengan_lama_ditolak(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->buatPesananLunas($pelanggan, $this->buatLapangan(), [[$this->hariKe(2), '10:00']]);
        $id = $this->detailPertama($pesanan)->id_detail_pesanan;

        $this->ajukan($pelanggan, $pesanan, [$id => [$this->hariKe(-1), '10:00']])->assertSessionHasErrors('sesi.' . $id . '.tanggal_baru');
        $this->ajukan($pelanggan, $pesanan, [$id => [$this->hariKe(2), '10:00']])->assertSessionHas('galat');
        $this->ajukan($pelanggan, $pesanan, [$id => [$this->hariKe(3), '22:00']])->assertSessionHasErrors('sesi.' . $id . '.jam_baru');

        $this->assertDatabaseCount('reschedule', 0);
    }

    public function test_alasan_wajib_dan_minimal_satu_sesi_dipilih(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->buatPesananLunas($pelanggan, $this->buatLapangan(), [[$this->hariKe(2), '10:00']]);
        $id = $this->detailPertama($pesanan)->id_detail_pesanan;

        $this->ajukan($pelanggan, $pesanan, [$id => [$this->hariKe(3), '10:00']], '')->assertSessionHasErrors('alasan');

        $this->actingAs($pelanggan)->post(route('pelanggan.reschedule.store', $pesanan), [
            'alasan' => 'Alasan yang cukup panjang.',
            'sesi' => [$id => ['tanggal_baru' => $this->hariKe(3), 'jam_baru' => '10:00']], // tidak dicentang
        ])->assertSessionHasErrors('sesi');

        $this->assertDatabaseCount('reschedule', 0);
    }

    public function test_pelanggan_lain_dan_admin_tidak_bisa_mengakses(): void
    {
        $pemilik = $this->buatPengguna();
        $pesanan = $this->buatPesananLunas($pemilik, $this->buatLapangan(), [[$this->hariKe(2), '10:00']]);
        $id = $this->detailPertama($pesanan)->id_detail_pesanan;
        $lain = $this->buatPengguna();

        $this->actingAs($lain)->get(route('pelanggan.reschedule.create', $pesanan))->assertForbidden();
        $this->ajukan($lain, $pesanan, [$id => [$this->hariKe(3), '10:00']])->assertForbidden();
        $this->actingAs($this->buatPengguna('admin'))->get(route('pelanggan.reschedule.create', $pesanan))->assertForbidden();

        $this->ajukan($pemilik, $pesanan, [$id => [$this->hariKe(3), '10:00']]);
        $r = Reschedule::firstOrFail();
        $this->actingAs($pemilik)->patch(route('admin.reschedule.setujui', $r))->assertForbidden();
        $this->actingAs($pemilik)->patch(route('admin.reschedule.tolak', $r), ['alasan_tolak' => 'xxxxx'])->assertForbidden();
        $this->assertSame('menunggu', $r->fresh()->status);
    }

    // ---------- Persetujuan admin ----------

    public function test_setujui_memindahkan_slot_durasi_dan_harga_tetap(): void
    {
        $pelanggan = $this->buatPengguna();
        $admin = $this->buatPengguna('admin');
        $lapangan = $this->buatLapangan();
        $pesanan = $this->buatPesananLunas($pelanggan, $lapangan, [[$this->hariKe(2), '10:00'], [$this->hariKe(2), '11:00']]);
        $d = $this->detailPertama($pesanan);
        $totalAwal = $pesanan->total_harga;

        $this->ajukan($pelanggan, $pesanan, [$d->id_detail_pesanan => [$this->hariKe(5), '19:00']]);
        $this->actingAs($admin)->patch(route('admin.reschedule.setujui', Reschedule::first()))->assertSessionHas('sukses');

        // Baris yang sama berubah, tetap aktif
        $d->refresh();
        $this->assertSame($this->hariKe(5), $d->tanggal_main);
        $this->assertSame('19:00:00', $d->jam_mulai);
        $this->assertTrue($d->aktif);
        $this->assertSame(100000, $d->harga_satuan);

        // Durasi sama: jumlah sesi tetap 2, tidak ada baris aktif=false, total tidak berubah
        $pesanan->refresh();
        $this->assertSame(2, $pesanan->detail()->count());
        $this->assertSame(0, $pesanan->detail()->where('aktif', false)->count());
        $this->assertSame($totalAwal, $pesanan->total_harga);

        $r = Reschedule::first();
        $this->assertSame('disetujui', $r->status);
        $this->assertSame($admin->id_pengguna, $r->id_admin);
        $this->assertNotNull($r->tanggal_diproses);

        // Slot lama kosong (bisa dipesan orang lain), slot baru terisi (uq_jadwal_aktif)
        $lain = $this->buatPengguna();
        $this->actingAs($lain)->post(route('pelanggan.keranjang.store'), [
            'id_lapangan' => $lapangan->id_lapangan, 'tanggal_main' => $this->hariKe(2), 'jam_mulai' => '10:00',
        ])->assertSessionHas('sukses');
        $this->actingAs($lain)->post(route('pelanggan.keranjang.store'), [
            'id_lapangan' => $lapangan->id_lapangan, 'tanggal_main' => $this->hariKe(5), 'jam_mulai' => '19:00',
        ])->assertSessionHas('galat');

        // waktuSelesaiBermain ikut tanggal baru
        $this->assertSame($this->hariKe(5) . ' 20:00', $pesanan->load('detail')->waktuSelesaiBermain()->format('Y-m-d H:i'));
    }

    public function test_setujui_gagal_bila_slot_baru_bentrok_saat_disetujui(): void
    {
        $pelanggan = $this->buatPengguna();
        $lapangan = $this->buatLapangan();
        $pesanan = $this->buatPesananLunas($pelanggan, $lapangan, [[$this->hariKe(2), '10:00']]);
        $d = $this->detailPertama($pesanan);

        $this->ajukan($pelanggan, $pesanan, [$d->id_detail_pesanan => [$this->hariKe(3), '15:00']])->assertSessionHas('sukses');

        // Selama menunggu, slot baru diambil orang lain (slot tidak dikunci)
        $this->buatPesananLunas($this->buatPengguna(), $lapangan, [[$this->hariKe(3), '15:00']]);

        $this->actingAs($this->buatPengguna('admin'))->patch(route('admin.reschedule.setujui', Reschedule::first()))
            ->assertSessionHas('galat', fn($pesan) => str_contains($pesan, 'sudah terisi'));

        $this->assertSame('menunggu', Reschedule::first()->status);
        $this->assertSame($this->hariKe(2), $d->fresh()->tanggal_main);
    }

    public function test_dua_sesi_saling_bertukar_jam_bisa_disetujui(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->buatPesananLunas($pelanggan, $this->buatLapangan(), [[$this->hariKe(2), '10:00'], [$this->hariKe(2), '11:00']]);
        [$a, $b] = $pesanan->detail()->orderBy('jam_mulai')->get()->all();

        $this->ajukan($pelanggan, $pesanan, [
            $a->id_detail_pesanan => [$this->hariKe(2), '11:00'],
            $b->id_detail_pesanan => [$this->hariKe(2), '10:00'],
        ])->assertSessionHas('sukses');

        $this->actingAs($this->buatPengguna('admin'))->patch(route('admin.reschedule.setujui', Reschedule::first()))
            ->assertSessionHas('sukses');

        $this->assertSame('11:00:00', $a->fresh()->jam_mulai);
        $this->assertSame('10:00:00', $b->fresh()->jam_mulai);
    }

    public function test_tolak_wajib_alasan_dan_jadwal_lama_tetap(): void
    {
        $pelanggan = $this->buatPengguna();
        $admin = $this->buatPengguna('admin');
        $pesanan = $this->buatPesananLunas($pelanggan, $this->buatLapangan(), [[$this->hariKe(2), '10:00']]);
        $d = $this->detailPertama($pesanan);
        $this->ajukan($pelanggan, $pesanan, [$d->id_detail_pesanan => [$this->hariKe(3), '10:00']]);
        $r = Reschedule::first();

        $this->actingAs($admin)->patch(route('admin.reschedule.tolak', $r), ['alasan_tolak' => ''])->assertSessionHasErrors('alasan_tolak');
        $this->assertSame('menunggu', $r->fresh()->status);

        $this->actingAs($admin)->patch(route('admin.reschedule.tolak', $r), ['alasan_tolak' => 'Lapangan sedang perawatan.'])
            ->assertSessionHas('sukses');

        $r->refresh();
        $this->assertSame('ditolak', $r->status);
        $this->assertSame($admin->id_pengguna, $r->id_admin);
        $this->assertSame($this->hariKe(2), $d->fresh()->tanggal_main);

        // Pelanggan melihat alasan penolakan
        $this->actingAs($pelanggan)->get(route('pelanggan.reschedule.index'))->assertOk()->assertSee('Lapangan sedang perawatan.');
        $this->actingAs($pelanggan)->get(route('pelanggan.pesanan.show', $pesanan))->assertOk()->assertSee('Lapangan sedang perawatan.');

        // Sudah diproses tidak bisa disetujui lagi
        $this->actingAs($admin)->patch(route('admin.reschedule.setujui', $r))->assertSessionHas('galat');
    }

    public function test_admin_tidak_bisa_menandai_selesai_selama_ada_reschedule_menunggu(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->buatPesananLunas($pelanggan, $this->buatLapangan(), [[$this->hariKe(2), '10:00']]);
        $this->ajukan($pelanggan, $pesanan, [$this->detailPertama($pesanan)->id_detail_pesanan => [$this->hariKe(3), '10:00']]);

        $admin = $this->buatPengguna('admin');
        $this->actingAs($admin)->patch(route('admin.pesanan.selesai', $pesanan))
            ->assertSessionHas('galat', fn($pesan) => str_contains($pesan, 'reschedule'));
        $this->assertSame(Pesanan::STATUS_TERVERIFIKASI, $pesanan->fresh()->status_pesanan);

        $this->actingAs($admin)->get(route('admin.pesanan.show', $pesanan))->assertOk()->assertSee('Riwayat Reschedule');
    }

    public function test_halaman_admin_dan_ketersediaan(): void
    {
        $pelanggan = $this->buatPengguna();
        $lapangan = $this->buatLapangan();
        $pesanan = $this->buatPesananLunas($pelanggan, $lapangan, [[$this->hariKe(2), '10:00']]);
        $this->ajukan($pelanggan, $pesanan, [$this->detailPertama($pesanan)->id_detail_pesanan => [$this->hariKe(3), '10:00']], 'Alasan khusus uji halaman.');

        $this->actingAs($this->buatPengguna('admin'))->get(route('admin.reschedule.index'))
            ->assertOk()->assertSee($pesanan->kode_pesanan)->assertSee('Alasan khusus uji halaman.')->assertSee('Setujui');

        $this->actingAs($pelanggan)->getJson(route('pelanggan.reschedule.ketersediaan', [
            'id_lapangan' => $lapangan->id_lapangan, 'tanggal' => $this->hariKe(2),
        ]))->assertOk()->assertJson(['terisi' => ['10:00'], 'lewat' => []]);
    }

    public function test_ketersediaan_menandai_jam_lewat_dan_memvalidasi_input(): void
    {
        $pelanggan = $this->buatPengguna();
        $lapangan = $this->buatLapangan();

        // Kemarin: semua 14 jam sesi sudah lewat
        $this->actingAs($pelanggan)->getJson(route('pelanggan.reschedule.ketersediaan', [
            'id_lapangan' => $lapangan->id_lapangan, 'tanggal' => $this->hariKe(-1),
        ]))->assertOk()->assertJson(['terisi' => [], 'lewat' => DetailPesanan::jamSesi()]);

        $this->actingAs($pelanggan)->getJson(route('pelanggan.reschedule.ketersediaan', ['id_lapangan' => $lapangan->id_lapangan]))
            ->assertStatus(422)->assertJsonValidationErrors('tanggal');
        $this->actingAs($pelanggan)->getJson(route('pelanggan.reschedule.ketersediaan', ['id_lapangan' => 999999, 'tanggal' => $this->hariKe(1)]))
            ->assertStatus(422)->assertJsonValidationErrors('id_lapangan');
        $this->actingAs($pelanggan)->getJson(route('pelanggan.reschedule.ketersediaan', ['id_lapangan' => $lapangan->id_lapangan, 'tanggal' => '06-12-2026']))
            ->assertStatus(422)->assertJsonValidationErrors('tanggal');
    }
}
