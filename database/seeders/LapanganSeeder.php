<?php
namespace Database\Seeders;

use App\Models\JenisLapangan;
use App\Models\Lapangan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class LapanganSeeder extends Seeder
{
    // ===== Foto lapangan =====
    // Satu lokasi dengan foto upload admin: storage/app/public/lapangan/
    // Tiap lapangan seeder punya foto sendiri, ditulis di datanya masing-masing.
    // Kolom foto cukup berisi nama file, sama seperti hasil upload.

    public static function data(): array
    {
        return [
            [
                'nama_lapangan' => 'Lapangan 1 - Blue Panoramic',
                'jenis' => 'Panoramic',
                'harga_per_sesi' => 350000,
                'deskripsi' => 'Lapangan padel indoor berstandar internasional dengan kaca panoramik dan pencahayaan LED profesional.',
                'foto' => 'padel1.jpeg',
            ],
            [
                'nama_lapangan' => 'Lapangan 2 - Center Glass',
                'jenis' => 'Indoor',
                'harga_per_sesi' => 320000,
                'deskripsi' => 'Lapangan padel indoor dengan dinding kaca penuh, nyaman untuk permainan sepanjang hari.',
                'foto' => 'padel2.jpeg',
            ],
            [
                'nama_lapangan' => 'Lapangan 3 - Open Sky Arena',
                'jenis' => 'Outdoor',
                'harga_per_sesi' => 250000,
                'deskripsi' => 'Lapangan padel outdoor dengan pemandangan langit terbuka dan sirkulasi udara alami yang segar.',
                'foto' => 'padel3.jpeg',
            ],
        ];
    }

    public function run(): void
    {
        $data = self::data();
        $fotoSeeder = array_column($data, 'foto');

        foreach ($data as $baris) {
            if (! Storage::disk('public')->exists(Lapangan::FOLDER_FOTO . '/' . $baris['foto'])) {
                $this->command?->warn("Taruh gambar di storage/app/public/lapangan/{$baris['foto']} agar foto {$baris['nama_lapangan']} tampil.");
            }

            $lapangan = Lapangan::firstOrNew(['nama_lapangan' => $baris['nama_lapangan']]);
            $lapangan->fill([
                'id_jenis' => JenisLapangan::where('nama_jenis', $baris['jenis'])->value('id_jenis'),
                'harga_per_sesi' => $baris['harga_per_sesi'],
                'deskripsi' => $baris['deskripsi'],
                'status_lapangan' => 'aktif',
            ]);

            // Foto hasil upload admin (berkasnya masih ada) tidak ditimpa saat seeder dijalankan ulang.
            // Foto seeder, data lama, atau berkas yang hilang diganti dengan foto milik lapangan ini.
            $fotoUploadAdmin = $lapangan->fotoAda() && ! in_array($lapangan->foto, $fotoSeeder, true);
            if (! $fotoUploadAdmin) {
                $lapangan->foto = $baris['foto'];
            }

            $lapangan->save();
        }
    }
}
