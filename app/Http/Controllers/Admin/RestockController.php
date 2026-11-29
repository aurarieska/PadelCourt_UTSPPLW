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
 * T5 - Restock / barang masuk.
 * Dampak: STOK alat bertambah.
 */
class RestockController extends Controller
{
    public function index(): View
    {
        $restock = Restock::with(['alat', 'admin'])->orderByDesc('tanggal_restock')->paginate(10);

        return view('admin.restock.index', compact('restock'));
    }

    public function create(): View
    {
        $daftarAlat = Alat::orderBy('nama_alat')->get();

        return view('admin.restock.create', compact('daftarAlat'));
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

        return redirect()->route('admin.restock.index')->with('sukses', 'Restock tersimpan, stok bertambah.');
    }
}
