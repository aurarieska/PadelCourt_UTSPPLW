<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AlatRequest;
use App\Models\Alat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** M3 - Data master Alat (barang yang dijual). */
class AlatController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));

        $alat = Alat::when($cari !== '', fn ($q) => $q->where('nama_alat', 'ilike', "%{$cari}%"))
            ->orderBy('nama_alat')
            ->paginate(10)
            ->withQueryString();

        return view('admin.alat.index', compact('alat', 'cari'));
    }

    public function create(): View
    {
        return view('admin.alat.create');
    }

    public function store(AlatRequest $request): RedirectResponse
    {
        Alat::create($request->validated());

        return redirect()->route('admin.alat.index')->with('sukses', 'Alat berhasil ditambahkan.');
    }

    public function edit(Alat $alat): View
    {
        return view('admin.alat.edit', compact('alat'));
    }

    public function update(AlatRequest $request, Alat $alat): RedirectResponse
    {
        // Stok tidak diubah di sini; hanya lewat penjualan dan restock
        $alat->update($request->safe()->only(['nama_alat', 'harga']));

        return redirect()->route('admin.alat.index')->with('sukses', 'Alat berhasil diperbarui.');
    }

    public function destroy(Alat $alat): RedirectResponse
    {
        if ($alat->detailPenjualan()->exists() || $alat->restock()->exists()) {
            return back()->with('galat', "Alat \"{$alat->nama_alat}\" sudah memiliki riwayat transaksi sehingga tidak dapat dihapus.");
        }

        $alat->delete();

        return redirect()->route('admin.alat.index')->with('sukses', 'Alat berhasil dihapus.');
    }
}
