<?php

namespace Database\Seeders;

use App\Models\Alat;
use Illuminate\Database\Seeder;

class AlatSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['Bola Padel (tabung isi 3)', 45000, 30],
            ['Grip Raket Padel', 25000, 50],
            ['Air Mineral 600 ml', 5000, 100],
            ['Minuman Isotonik', 12000, 60],
            ['Kaos Kaki Olahraga', 30000, 20],
        ];

        foreach ($data as [$nama, $harga, $stok]) {
            Alat::updateOrCreate(['nama_alat' => $nama], ['harga' => $harga, 'stok' => $stok]);
        }
    }
}
