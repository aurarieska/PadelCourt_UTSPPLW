<?php

namespace Tests\Feature;

use App\Models\Lapangan;
use Database\Seeders\JenisLapanganSeeder;
use Database\Seeders\LapanganSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Foto lapangan: upload admin dan foto seeder (padel1-3.jpeg) sama-sama di storage/app/public/lapangan
class LapanganFotoTest extends PadelTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function taruhFotoSeeder(): void
    {
        foreach (['padel1.jpeg', 'padel2.jpeg', 'padel3.jpeg'] as $foto) {
            Storage::disk('public')->put('lapangan/' . $foto, 'gambar');
        }
    }

    public function test_aksesor_foto_mengarah_ke_storage_lapangan(): void
    {
        Storage::disk('public')->put('lapangan/abc.jpg', 'isi');
        $this->assertSame(asset('storage/lapangan/abc.jpg'), $this->buatLapangan(['foto' => 'abc.jpg'])->foto_url);
        $this->assertNull($this->buatLapangan(['foto' => null])->foto_url);
        // Berkas hilang atau data lama "images/..." -> null (tampil "Belum ada foto", bukan gambar rusak)
        $this->assertNull($this->buatLapangan(['foto' => 'hilang.jpg'])->foto_url);
        $this->assertNull($this->buatLapangan(['foto' => 'images/lapangan/lama.jpg'])->foto_url);
    }

    public function test_upload_foto_disimpan_di_storage_lapangan_dan_foto_lama_dihapus(): void
    {
        Storage::disk('public')->put('lapangan/lama.jpg', 'isi');
        $lapangan = $this->buatLapangan(['foto' => 'lama.jpg']);

        $this->actingAs($this->buatPengguna('admin'))->put(route('admin.lapangan.update', $lapangan), [
            'nama_lapangan' => 'Lapangan Tes',
            'id_jenis' => $lapangan->id_jenis,
            'harga_per_sesi' => '100.000',
            'aktif' => '1',
            'foto' => UploadedFile::fake()->image('baru.jpg'),
        ])->assertRedirect(route('admin.lapangan.index'));

        $lapangan->refresh();
        Storage::disk('public')->assertExists('lapangan/' . $lapangan->foto);
        Storage::disk('public')->assertMissing('lapangan/lama.jpg');
    }

    public function test_hapus_lapangan_ikut_menghapus_berkas_fotonya(): void
    {
        Storage::disk('public')->put('lapangan/upload.jpg', 'isi');
        $lapangan = $this->buatLapangan(['foto' => 'upload.jpg']);

        $this->actingAs($this->buatPengguna('admin'))->delete(route('admin.lapangan.destroy', $lapangan));

        Storage::disk('public')->assertMissing('lapangan/upload.jpg');
    }

    public function test_seeder_memberi_foto_berbeda_untuk_tiap_lapangan(): void
    {
        $this->taruhFotoSeeder();
        $this->seed([JenisLapanganSeeder::class, LapanganSeeder::class]);

        $this->assertSame([
            'Lapangan 1 - Blue Panoramic' => 'padel1.jpeg',
            'Lapangan 2 - Center Glass' => 'padel2.jpeg',
            'Lapangan 3 - Open Sky Arena' => 'padel3.jpeg',
        ], Lapangan::orderBy('id_lapangan')->pluck('foto', 'nama_lapangan')->all());
        $this->assertSame(
            asset('storage/lapangan/padel2.jpeg'),
            Lapangan::where('nama_lapangan', 'Lapangan 2 - Center Glass')->first()->foto_url
        );
    }

    public function test_berkas_foto_yang_dipakai_bersama_tidak_dihapus_selama_masih_dipakai(): void
    {
        Storage::disk('public')->put('lapangan/bersama.jpg', 'isi');
        $satu = $this->buatLapangan(['nama_lapangan' => 'Satu', 'foto' => 'bersama.jpg']);
        $dua = $this->buatLapangan(['nama_lapangan' => 'Dua', 'foto' => 'bersama.jpg']);
        $admin = $this->buatPengguna('admin');

        $this->actingAs($admin)->delete(route('admin.lapangan.destroy', $satu));
        Storage::disk('public')->assertExists('lapangan/bersama.jpg');

        $this->actingAs($admin)->delete(route('admin.lapangan.destroy', $dua));
        Storage::disk('public')->assertMissing('lapangan/bersama.jpg');
    }

    public function test_seeder_ulang_tidak_menimpa_foto_upload_dan_memperbaiki_data_lama(): void
    {
        $this->taruhFotoSeeder();
        $this->seed([JenisLapanganSeeder::class, LapanganSeeder::class]);

        Storage::disk('public')->put('lapangan/upload-admin.jpg', 'isi');
        Lapangan::where('nama_lapangan', 'Lapangan 1 - Blue Panoramic')->update(['foto' => 'upload-admin.jpg']);
        // Berkas yang sudah hilang dan data lama "images/..." diganti foto milik lapangannya
        Lapangan::where('nama_lapangan', 'Lapangan 2 - Center Glass')->update(['foto' => 'berkas-hilang.jpeg']);
        Lapangan::where('nama_lapangan', 'Lapangan 3 - Open Sky Arena')->update(['foto' => 'images/lapangan/lama.jpg']);

        $this->seed(LapanganSeeder::class);

        $this->assertSame('upload-admin.jpg', Lapangan::where('nama_lapangan', 'Lapangan 1 - Blue Panoramic')->value('foto'));
        $this->assertSame('padel2.jpeg', Lapangan::where('nama_lapangan', 'Lapangan 2 - Center Glass')->value('foto'));
        $this->assertSame('padel3.jpeg', Lapangan::where('nama_lapangan', 'Lapangan 3 - Open Sky Arena')->value('foto'));
    }
}
