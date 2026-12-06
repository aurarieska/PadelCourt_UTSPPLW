<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Lapangan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Jadwal lapangan.
 * Filter: tanggal (default hari ini) + lapangan (default lapangan aktif pertama).
 * Baris = jam mulai 08:00 s.d. 21:00 (DetailPesanan::jamSesi()) untuk SATU lapangan,
 * supaya tabel tidak melebar walau jumlah lapangan bertambah.
 * Hanya sesi aktif (aktif = true) yang ditampilkan; sisanya "Kosong". Walk-in ikut tampil.
 */
class JadwalController extends Controller
{
    public function index(Request $request): View
    {
        $input = $request->query('tanggal');
        $tanggal = ($input && Validator::make(['t' => $input], ['t' => 'date_format:Y-m-d'])->passes())
            ? Carbon::createFromFormat('Y-m-d', $input)->startOfDay()
            : today();
        $tgl = $tanggal->toDateString();

        $daftarLapangan = Lapangan::aktif()->orderBy('id_lapangan')->get(['id_lapangan', 'nama_lapangan']);

        // Lapangan terpilih harus aktif; selain itu kembali ke lapangan aktif pertama
        $lapangan = $daftarLapangan->firstWhere('id_lapangan', (int) $request->query('lapangan'))
            ?? $daftarLapangan->first();

        // 'HH:MM' => DetailPesanan (beserta pesanannya)
        $terisi = $lapangan
            ? DetailPesanan::with('pesanan:id_pesanan,kode_pesanan,nama_pemesan,no_telepon_pemesan,jenis_pesanan,status_pesanan')
                ->where('aktif', true)
                ->where('tanggal_main', $tgl)
                ->where('id_lapangan', $lapangan->id_lapangan)
                ->get()
                ->keyBy(fn($d) => substr($d->jam_mulai, 0, 5))
            : collect();

        return view('admin.jadwal.index', [
            'tanggal' => $tanggal,
            'tgl' => $tgl,
            'daftarLapangan' => $daftarLapangan,
            'lapangan' => $lapangan,
            'jamSesi' => DetailPesanan::jamSesi(),
            'terisi' => $terisi,
        ]);
    }
}
