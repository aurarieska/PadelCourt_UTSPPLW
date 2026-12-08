<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BalasUlasanRequest;
use App\Models\Ulasan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Daftar rating & ulasan pelanggan (admin).
 * Filter: status balasan (semua / belum dibalas / sudah dibalas) dan jumlah bintang.
 * Balasan wajib diisi, maksimal 500 karakter, dan boleh diubah lagi; waktu balasan ikut disimpan.
 */
class UlasanController extends Controller
{
    // Kunci tab di URL
    private const TAB = ['semua', 'belum-dibalas', 'sudah-dibalas'];

    public function index(Request $request): View
    {
        $tab = $request->query('status', 'semua');
        if (! in_array($tab, self::TAB, true)) {
            $tab = 'semua';
        }

        // Bintang di luar 1-5 atau bukan angka diabaikan
        $bintang = filter_var($request->query('bintang'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => Ulasan::RATING_MIN, 'max_range' => Ulasan::RATING_MAKS],
        ]) ?: null;

        $ulasan = Ulasan::with([
            'pesanan:id_pesanan,kode_pesanan',
            'pesanan.detail:id_detail_pesanan,id_pesanan,id_lapangan',
            'pesanan.detail.lapangan:id_lapangan,nama_lapangan',
            'pengguna:id_pengguna,nama_pengguna',
        ])
            ->when($tab === 'belum-dibalas', fn($q) => $q->belumDibalas())
            ->when($tab === 'sudah-dibalas', fn($q) => $q->sudahDibalas())
            ->when($bintang, fn($q, $b) => $q->where('rating', $b))
            ->orderByDesc('dibuat_pada')
            ->orderByDesc('id_ulasan')
            ->paginate(10)
            ->withQueryString();

        $jumlahBelumDibalas = Ulasan::belumDibalas()->count();

        return view('admin.ulasan.index', compact('ulasan', 'tab', 'bintang', 'jumlahBelumDibalas'));
    }

    public function show(Ulasan $ulasan): View
    {
        $ulasan->load(['pesanan.detail.lapangan', 'pengguna']);

        return view('admin.ulasan.show', compact('ulasan'));
    }

    public function balas(BalasUlasanRequest $request, Ulasan $ulasan): RedirectResponse
    {
        $sudahAda = $ulasan->sudahDibalas();

        $ulasan->update([
            'balasan' => $request->input('balasan'),
            'dibalas_pada' => now(),
        ]);

        return redirect()->route('admin.ulasan.show', $ulasan)
            ->with('sukses', $sudahAda ? 'Balasan berhasil diperbarui.' : 'Balasan berhasil dikirim.');
    }
}
