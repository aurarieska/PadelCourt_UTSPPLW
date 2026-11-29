<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Laporan / rekap dengan Query Builder (join, groupBy, agregat). */
class LaporanController extends Controller
{
    private const STATUS_SAH = ['terverifikasi', 'selesai'];

    public function index(Request $request): View
    {
        $tahun = (int) $request->query('tahun', now()->year);

        // 1) Pendapatan sewa lapangan per lapangan (join 3 tabel + COUNT + SUM)
        $perLapangan = DB::table('detail_pesanan as d')
            ->join('pesanan as p', 'p.id_pesanan', '=', 'd.id_pesanan')
            ->join('lapangan as l', 'l.id_lapangan', '=', 'd.id_lapangan')
            ->whereIn('p.status_pesanan', self::STATUS_SAH)
            ->where('d.aktif', true)
            ->whereRaw('EXTRACT(YEAR FROM p.tanggal_pesan) = ?', [$tahun])
            ->selectRaw('l.nama_lapangan, COUNT(*) as jumlah_sesi, SUM(d.harga_satuan) as pendapatan')
            ->groupBy('l.id_lapangan', 'l.nama_lapangan')
            ->orderByDesc('pendapatan')
            ->get();

        // 2) Penjualan alat per alat (join 3 tabel + SUM)
        $perAlat = DB::table('detail_penjualan as d')
            ->join('penjualan as p', 'p.id_penjualan', '=', 'd.id_penjualan')
            ->join('alat as a', 'a.id_alat', '=', 'd.id_alat')
            ->whereRaw('EXTRACT(YEAR FROM p.tanggal_jual) = ?', [$tahun])
            ->selectRaw('a.nama_alat, SUM(d.jumlah) as terjual, SUM(d.jumlah * d.harga_satuan) as pendapatan')
            ->groupBy('a.id_alat', 'a.nama_alat')
            ->orderByDesc('terjual')
            ->get();

        // 3) Rekap pendapatan per bulan: lapangan + alat
        $bulanLapangan = DB::table('pesanan')
            ->whereIn('status_pesanan', self::STATUS_SAH)
            ->whereRaw('EXTRACT(YEAR FROM tanggal_pesan) = ?', [$tahun])
            ->selectRaw("to_char(tanggal_pesan, 'YYYY-MM') as bulan, SUM(total_harga) as total")
            ->groupByRaw("to_char(tanggal_pesan, 'YYYY-MM')")
            ->pluck('total', 'bulan');

        $bulanAlat = DB::table('penjualan')
            ->whereRaw('EXTRACT(YEAR FROM tanggal_jual) = ?', [$tahun])
            ->selectRaw("to_char(tanggal_jual, 'YYYY-MM') as bulan, SUM(total_harga) as total")
            ->groupByRaw("to_char(tanggal_jual, 'YYYY-MM')")
            ->pluck('total', 'bulan');

        $rekap = collect(range(1, 12))->map(function ($m) use ($tahun, $bulanLapangan, $bulanAlat) {
            $kunci = sprintf('%d-%02d', $tahun, $m);
            $lap = (int) ($bulanLapangan[$kunci] ?? 0);
            $alat = (int) ($bulanAlat[$kunci] ?? 0);

            return ['bulan' => $kunci, 'lapangan' => $lap, 'alat' => $alat, 'total' => $lap + $alat];
        });

        return view('admin.laporan.index', compact('tahun', 'perLapangan', 'perAlat', 'rekap'));
    }
}
