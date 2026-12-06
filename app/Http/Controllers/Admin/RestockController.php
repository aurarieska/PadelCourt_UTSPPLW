<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Restock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * T5 - Kelola Stok.
 * - Halaman index = kartu stok: gabungan stok MASUK (restock) dan stok KELUAR (penjualan alat),
 *   lengkap dengan stok alat setelah setiap transaksi.
 * - Tambah Stok (create/store) = restock / barang masuk. Dampak: STOK alat bertambah.
 * Nama route tetap admin.restock.* agar tautan lama tidak rusak.
 */
class RestockController extends Controller
{
    public function index(Request $request): View
    {
        $daftarAlat = Alat::orderBy('nama_alat')->get(['id_alat', 'nama_alat', 'stok']);

        $idAlat = $daftarAlat->firstWhere('id_alat', (int) $request->query('alat'))?->id_alat;
        $jenis = in_array($request->query('jenis'), ['masuk', 'keluar'], true) ? $request->query('jenis') : null;

        // Stok masuk: setiap baris restock
        $masuk = DB::table('restock as r')
            ->join('pengguna as u', 'u.id_pengguna', '=', 'r.id_admin')
            ->selectRaw("'masuk' AS jenis, r.id_restock AS urut, r.id_alat, r.tanggal_restock AS waktu,
                r.jumlah AS stok_masuk, 0 AS stok_keluar, r.catatan::varchar AS catatan,
                u.nama_pengguna AS nama_admin, NULL::integer AS id_penjualan, NULL::varchar AS kode_pesanan");

        // Stok keluar: setiap alat di dalam penjualan
        $keluar = DB::table('detail_penjualan as d')
            ->join('penjualan as p', 'p.id_penjualan', '=', 'd.id_penjualan')
            ->join('pengguna as u', 'u.id_pengguna', '=', 'p.id_admin')
            ->leftJoin('pesanan as ps', 'ps.id_pesanan', '=', 'p.id_pesanan')
            ->selectRaw("'keluar' AS jenis, d.id_detail_penjualan AS urut, d.id_alat, p.tanggal_jual AS waktu,
                0 AS stok_masuk, d.jumlah AS stok_keluar, NULL::varchar AS catatan,
                u.nama_pengguna AS nama_admin, p.id_penjualan, ps.kode_pesanan::varchar AS kode_pesanan");

        // Stok setelah transaksi = stok sekarang - (total masuk - keluar) dari semua transaksi SESUDAHNYA.
        // Dihitung sebelum filter agar angkanya tetap benar walau tabel disaring.
        $kartuStok = DB::query()
            ->fromSub($masuk->unionAll($keluar), 'm')
            ->join('alat as a', 'a.id_alat', '=', 'm.id_alat')
            ->selectRaw('m.*, a.nama_alat,
                a.stok - COALESCE(SUM(m.stok_masuk - m.stok_keluar) OVER (
                    PARTITION BY m.id_alat
                    ORDER BY m.waktu DESC, m.jenis DESC, m.urut DESC
                    ROWS BETWEEN UNBOUNDED PRECEDING AND 1 PRECEDING
                ), 0) AS stok_setelah');

        $mutasi = DB::query()
            ->fromSub($kartuStok, 'k')
            ->when($idAlat, fn($q) => $q->where('k.id_alat', $idAlat))
            ->when($jenis, fn($q) => $q->where('k.jenis', $jenis))
            ->orderByDesc('k.waktu')
            ->orderByDesc('k.jenis')
            ->orderByDesc('k.urut')
            ->paginate(15)
            ->withQueryString();

        return view('admin.restock.index', compact('mutasi', 'daftarAlat', 'idAlat', 'jenis'));
    }

    public function create(Request $request): View
    {
        $daftarAlat = Alat::orderBy('nama_alat')->get();
        $dipilih = $request->query('alat');

        return view('admin.restock.create', compact('daftarAlat', 'dipilih'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_alat' => 'required|integer|exists:alat,id_alat',
            'jumlah' => 'required|integer|min:1|max:100000',
            'catatan' => 'nullable|string|max:255',
        ], [
            'id_alat.required' => 'Alat wajib dipilih.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.min' => 'Jumlah minimal 1.',
        ]);

        DB::transaction(function () use ($data) {
            $alat = Alat::lockForUpdate()->findOrFail($data['id_alat']);

            Restock::create([
                'id_alat' => $alat->id_alat,
                'id_admin' => Auth::id(),
                'jumlah' => $data['jumlah'],
                'tanggal_restock' => now(),
                'catatan' => $data['catatan'] ?? null,
            ]);

            $alat->increment('stok', $data['jumlah']);
        });

        return redirect()->route('admin.restock.index')->with('sukses', 'Stok berhasil ditambahkan.');
    }
}
