<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\UlasanRequest;
use App\Models\Pesanan;
use App\Models\Ulasan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Rating & ulasan oleh pelanggan.
 * Aturan: pesanan milik sendiri, jenis daring, status selesai, dan belum pernah diulas (1 pesanan = 1 ulasan).
 * Foto opsional, disimpan di storage/app/public/ulasan; kolom foto hanya berisi nama file.
 */
class UlasanController extends Controller
{
    public function create(Pesanan $pesanan): View|RedirectResponse
    {
        $this->pastikanMilikSaya($pesanan);
        $pesanan->load(['detail.lapangan', 'ulasan']);

        if ($alasan = $pesanan->alasanTidakBisaDiulas()) {
            return redirect()->route('pelanggan.pesanan.show', $pesanan)->with('galat', $alasan);
        }

        return view('pelanggan.ulasan.create', compact('pesanan'));
    }

    public function store(UlasanRequest $request, Pesanan $pesanan): RedirectResponse
    {
        $this->pastikanMilikSaya($pesanan);

        // Cek awal sebelum berkas disimpan, supaya tidak ada foto yatim untuk permintaan yang pasti ditolak
        if ($alasan = $pesanan->alasanTidakBisaDiulas()) {
            return redirect()->route('pelanggan.pesanan.show', $pesanan)->with('galat', $alasan);
        }

        $foto = $request->hasFile('foto')
            ? basename($request->file('foto')->store(Ulasan::FOLDER_FOTO, 'public'))
            : null;

        try {
            $galat = DB::transaction(function () use ($request, $pesanan, $foto) {
                // Kunci baris pesanan agar dua kiriman bersamaan tidak sama-sama lolos pengecekan
                $p = Pesanan::lockForUpdate()->findOrFail($pesanan->id_pesanan);

                if ($alasan = $p->alasanTidakBisaDiulas()) {
                    return $alasan;
                }

                Ulasan::create([
                    'id_pesanan' => $p->id_pesanan,
                    'id_pengguna' => Auth::id(),
                    'rating' => (int) $request->input('rating'),
                    'teks' => $request->input('teks'),
                    'foto' => $foto,
                    'dibuat_pada' => now(),
                ]);

                return null;
            });
        } catch (UniqueConstraintViolationException) {
            // Pengaman terakhir: index unique id_pesanan menolak ulasan kedua
            $galat = 'Pesanan ini sudah pernah diberi rating. Satu pesanan hanya boleh punya satu ulasan.';
        } catch (\Throwable $e) {
            $this->hapusFoto($foto);
            throw $e;
        }

        if ($galat) {
            $this->hapusFoto($foto);

            return redirect()->route('pelanggan.pesanan.show', $pesanan)->with('galat', $galat);
        }

        return redirect()->route('pelanggan.pesanan.show', $pesanan)
            ->with('sukses', 'Terima kasih! Rating dan ulasan Anda sudah terkirim.');
    }

    private function hapusFoto(?string $foto): void
    {
        if ($foto) {
            Storage::disk('public')->delete(Ulasan::FOLDER_FOTO . '/' . $foto);
        }
    }

    private function pastikanMilikSaya(Pesanan $pesanan): void
    {
        abort_unless((int) $pesanan->id_pengguna === (int) Auth::id(), 403);
    }
}
