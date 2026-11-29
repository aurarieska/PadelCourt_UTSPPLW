<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Penjualan;
use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * T4 - Penjualan alat (header-detail, DB::transaction()).
 * Dampak: STOK alat berkurang.
 */
class PenjualanController extends Controller
{
    public function index(): View
    {
        $penjualan = Penjualan::with(['admin', 'pesanan'])->withCount('detail')
            ->orderByDesc('tanggal_jual')->paginate(10);

        return view('admin.penjualan.index', compact('penjualan'));
    }

    public function create(Request $request): View
    {
        $daftarAlat = Alat::where('stok', '>', 0)->orderBy('nama_alat')->get();
        $kode = $request->query('kode');

        return view('admin.penjualan.create', compact('daftarAlat', 'kode'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_pesanan' => 'nullable|string|exists:pesanan,kode_pesanan',
            'items' => 'required|array|min:1',
            'items.*.id_alat' => 'required|integer|exists:alat,id_alat',
            'items.*.jumlah' => 'required|integer|min:1|max:1000',
        ], [
            'kode_pesanan.exists' => 'Kode pesanan tidak ditemukan.',
            'items.required' => 'Pilih minimal satu alat.',
            'items.*.id_alat.required' => 'Alat wajib dipilih pada setiap baris.',
            'items.*.jumlah.min' => 'Jumlah minimal 1.',
        ]);

        // Baris dengan alat yang sama digabung
        $gabung = collect($data['items'])->groupBy('id_alat')->map(fn ($g) => (int) $g->sum('jumlah'));

        $penjualan = DB::transaction(function () use ($gabung, $data) {
            // Kunci baris alat agar dua admin yang menjual bersamaan tidak membuat stok minus
            $alat = Alat::whereIn('id_alat', $gabung->keys())->lockForUpdate()->get()->keyBy('id_alat');

            $total = 0;
            $baris = [];
            foreach ($gabung as $id => $jumlah) {
                $a = $alat[$id];

                if ($a->stok < $jumlah) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$a->nama_alat} tidak cukup (tersisa {$a->stok}).",
                    ]);
                }

                $baris[] = ['id_alat' => $a->id_alat, 'jumlah' => $jumlah, 'harga_satuan' => $a->harga];
                $total += $jumlah * $a->harga;
            }

            $idPesanan = ! empty($data['kode_pesanan'])
                ? Pesanan::where('kode_pesanan', $data['kode_pesanan'])->value('id_pesanan')
                : null;

            $penjualan = Penjualan::create([
                'id_pesanan' => $idPesanan,
                'id_admin' => Auth::id(),
                'tanggal_jual' => now(),
                'total_harga' => $total,
            ]);

            foreach ($baris as $b) {
                $penjualan->detail()->create($b);
                Alat::where('id_alat', $b['id_alat'])->decrement('stok', $b['jumlah']);
            }

            return $penjualan;
        });

        return redirect()->route('admin.penjualan.show', $penjualan)->with('sukses', 'Penjualan tersimpan, stok diperbarui.');
    }

    public function show(Penjualan $penjualan): View
    {
        $penjualan->load(['detail.alat', 'admin', 'pesanan']);

        return view('admin.penjualan.show', compact('penjualan'));
    }
}
