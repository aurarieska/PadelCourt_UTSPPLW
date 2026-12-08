<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Keranjang;
use App\Models\Pesanan;
use App\Services\MidtransService;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * T1 - Pemesanan daring (header-detail, disimpan dengan DB::transaction()).
 * Alur: keranjang -> checkout -> bayar lewat Midtrans Snap -> lunas otomatis (webhook / cek status).
 */
class PemesananController extends Controller
{
    public function checkout(): RedirectResponse
    {
        $user = Auth::user();
        $item = Keranjang::where('id_pengguna', $user->id_pengguna)->get();

        if ($item->isEmpty()) {
            return back()->with('galat', 'Keranjang masih kosong.');
        }

        foreach ($item as $i) {
            if (Carbon::parse($i->tanggal_main . ' ' . $i->jam_mulai)->isPast()) {
                return back()->with('galat', 'Ada sesi di keranjang yang sudah lewat. Hapus sesi tersebut.');
            }
        }

        try {
            $pesanan = DB::transaction(function () use ($user, $item) {
                $pesanan = Pesanan::create([
                    'kode_pesanan' => $this->kodeBaru(),
                    'id_pengguna' => $user->id_pengguna,
                    'nama_pemesan' => $user->nama_pengguna,
                    'no_telepon_pemesan' => $user->no_telepon,
                    'jenis_pesanan' => 'daring',
                    'tanggal_pesan' => now(),
                    'batas_bayar' => now()->addMinutes((int) config('midtrans.batas_bayar_menit', 30)),
                    'total_harga' => $item->sum('harga_satuan'),
                    'status_pesanan' => Pesanan::STATUS_MENUNGGU_PEMBAYARAN,
                ]);

                foreach ($item as $i) {
                    $pesanan->detail()->create([
                        'id_lapangan' => $i->id_lapangan,
                        'tanggal_main' => $i->tanggal_main,
                        'jam_mulai' => $i->jam_mulai,
                        'harga_satuan' => $i->harga_satuan,
                        'aktif' => true,
                    ]);
                }

                Keranjang::where('id_pengguna', $user->id_pengguna)->delete();

                return $pesanan;
            });
        } catch (UniqueConstraintViolationException) {
            // Index uq_jadwal_aktif menolak sesi yang baru saja diambil orang lain
            return back()->with('galat', 'Ada sesi yang baru saja dipesan orang lain. Hapus sesi itu lalu coba lagi.');
        }

        return redirect()->route('pelanggan.pesanan.show', $pesanan)
            ->with('sukses', 'Pesanan dibuat. Selesaikan pembayaran dalam 30 menit.');
    }

    public function index(): View
    {
        $pesanan = Pesanan::with('ulasan')->withCount('detail')->where('id_pengguna', Auth::id())
            ->orderByDesc('tanggal_pesan')->paginate(10);

        return view('pesanan.index', compact('pesanan'));
    }

    public function show(Pesanan $pesanan): View
    {
        $this->pastikanMilikSaya($pesanan);
        $pesanan->load(['detail.lapangan', 'transaksi', 'reschedule.detail', 'ulasan']);

        return view('pesanan.show', [
            'pesanan' => $pesanan,
            'alasanTidakBisaReschedule' => $pesanan->alasanTidakBisaReschedule(),
        ]);
    }

    /**
     * Membuat (atau memakai ulang) Snap token. Dipanggil lewat fetch() dari tombol "Bayar sekarang".
     * Satu pesanan = satu order_id di Midtrans, jadi token disimpan dan dipakai ulang.
     */
    public function bayar(Pesanan $pesanan, MidtransService $midtrans): JsonResponse
    {
        $this->pastikanMilikSaya($pesanan);

        if (! $midtrans->terkonfigurasi()) {
            return response()->json(['pesan' => 'Pembayaran online belum dikonfigurasi. Hubungi admin.'], 503);
        }

        try {
            $hasil = DB::transaction(function () use ($pesanan, $midtrans) {
                $p = Pesanan::lockForUpdate()->findOrFail($pesanan->id_pesanan);

                if ($p->status_pesanan !== Pesanan::STATUS_MENUNGGU_PEMBAYARAN) {
                    return ['pesan' => 'Pesanan ini tidak dapat dibayar lagi.'];
                }
                // Sisakan minimal 1 menit agar kedaluwarsa Midtrans tidak melewati batas_bayar
                if ($p->batas_bayar && now()->addMinute()->greaterThan($p->batas_bayar)) {
                    return ['pesan' => 'Batas waktu pembayaran sudah lewat.'];
                }

                if (! $p->snap_token) {
                    $p->update(['snap_token' => $midtrans->buatSnapToken($p)]);
                }

                return ['token' => $p->snap_token];
            });
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['pesan' => 'Gagal menghubungi layanan pembayaran. Coba lagi beberapa saat.'], 502);
        }

        return isset($hasil['token'])
            ? response()->json($hasil)
            : response()->json($hasil, 422);
    }

    /**
     * Sinkronisasi lewat Status API. Dipanggil saat pelanggan kembali dari Midtrans
     * (callbacks.finish / popup ditutup) atau lewat tombol "Cek status pembayaran".
     */
    public function cek(Pesanan $pesanan, MidtransService $midtrans): RedirectResponse
    {
        $this->pastikanMilikSaya($pesanan);
        $kembali = redirect()->route('pelanggan.pesanan.show', $pesanan);

        if ($pesanan->status_pesanan !== Pesanan::STATUS_MENUNGGU_PEMBAYARAN) {
            return $kembali;
        }

        try {
            $hasil = $midtrans->sinkronkan($pesanan);
        } catch (\Throwable $e) {
            report($e);

            return $kembali->with('galat', 'Status pembayaran belum dapat diperiksa. Coba lagi beberapa saat.');
        }

        return match ($hasil) {
            MidtransService::HASIL_LUNAS => $kembali->with('sukses', 'Pembayaran berhasil. Pesanan Anda sudah lunas.'),
            MidtransService::HASIL_BATAL => $kembali->with('galat', 'Pembayaran tidak berhasil atau kedaluwarsa. Pesanan dibatalkan.'),
            MidtransService::HASIL_PENDING => $kembali->with('galat', 'Pembayaran belum diterima. Selesaikan pembayaran lalu cek status lagi.'),
            default => $kembali->with('galat', 'Belum ada pembayaran untuk pesanan ini. Klik "Bayar sekarang".'),
        };
    }

    public function batal(Pesanan $pesanan, MidtransService $midtrans): RedirectResponse
    {
        $this->pastikanMilikSaya($pesanan);

        // ===== Midtrans =====
        // Cek dulu ke Midtrans: jangan membatalkan pesanan yang ternyata sudah dibayar
        if ($pesanan->snap_token && $pesanan->status_pesanan === Pesanan::STATUS_MENUNGGU_PEMBAYARAN) {
            try {
                $hasil = $midtrans->sinkronkan($pesanan);
            } catch (\Throwable $e) {
                report($e);

                return back()->with('galat', 'Status pembayaran belum dapat diperiksa. Coba batalkan lagi beberapa saat.');
            }

            if ($hasil === MidtransService::HASIL_LUNAS) {
                return back()->with('galat', 'Pembayaran pesanan ini sudah diterima, jadi tidak dapat dibatalkan.');
            }
        }

        $berhasil = DB::transaction(function () use ($pesanan) {
            $p = Pesanan::lockForUpdate()->findOrFail($pesanan->id_pesanan);

            if ($p->status_pesanan !== Pesanan::STATUS_MENUNGGU_PEMBAYARAN) {
                return false;
            }

            $p->update(['status_pesanan' => Pesanan::STATUS_BATAL, 'alasan_batal' => 'pelanggan']);
            $p->detail()->update(['aktif' => false]); // jadwal dibuka kembali

            return true;
        });

        if ($berhasil && $pesanan->snap_token) {
            $midtrans->kedaluwarsakan($pesanan->kode_pesanan);
        }

        return $berhasil
            ? back()->with('sukses', 'Pesanan dibatalkan.')
            : back()->with('galat', 'Pesanan ini tidak dapat dibatalkan.');
    }

    private function pastikanMilikSaya(Pesanan $pesanan): void
    {
        abort_unless((int) $pesanan->id_pengguna === (int) Auth::id(), 403);
    }

    private function kodeBaru(): string
    {
        do {
            $kode = 'PC' . strtoupper(Str::random(8));
        } while (Pesanan::where('kode_pesanan', $kode)->exists());

        return $kode;
    }
}
