<?php

namespace Database\Seeders;

use App\Models\JenisLapangan;
use App\Models\Lapangan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class LapanganSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['Lapangan 1 - Blue Panoramic', 'Panoramic', 350000, 'Lapangan padel indoor berstandar internasional dengan kaca panoramik dan pencahayaan LED profesional.', 'lapangan-1.jpg'],
            ['Lapangan 2 - Center Glass', 'Indoor', 320000, 'Lapangan padel indoor dengan dinding kaca penuh, nyaman untuk permainan sepanjang hari.', 'lapangan-2.jpg'],
            ['Lapangan 3 - Open Sky Arena', 'Outdoor', 250000, 'Lapangan padel outdoor dengan pemandangan langit terbuka dan sirkulasi udara alami yang segar.', 'lapangan-3.jpg'],
        ];

        foreach ($data as [$nama, $jenis, $harga, $deskripsi, $foto]) {
            Lapangan::updateOrCreate(
                ['nama_lapangan' => $nama],
                [
                    'id_jenis' => JenisLapangan::where('nama_jenis', $jenis)->value('id_jenis'),
                    'harga_per_sesi' => $harga,
                    'deskripsi' => $deskripsi,
                    'foto' => $this->salinFoto($foto),
                    'status_lapangan' => 'aktif',
                ]
            );
        }
    }

    // Menyalin foto contoh dari repo ke storage publik; null bila berkasnya tidak ada
    private function salinFoto(string $berkas): ?string
    {
        $sumber = database_path('seeders/foto/' . $berkas);

        if (! File::exists($sumber)) {
            return null;
        }

        Storage::disk('public')->put('lapangan/' . $berkas, File::get($sumber));

        return $berkas;
    }
}
