<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Lapangan;
use App\Models\Pesanan;
use App\Models\Reschedule;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Kelola Reschedule (admin).
 * Setujui: cek ulang ketersediaan dengan DB::transaction + lockForUpdate, lalu ubah baris detail_pesanan
 *          yang sama (tanggal_main, jam_mulai). Slot lama otomatis kosong, slot baru terisi.
 * Tolak  : wajib alasan penolakan; jadwal lama tetap.
 */
class RescheduleController extends Controller
{
    private const TAB = [
        'menunggu' => Reschedule::STATUS_MENUNGGU,
        'disetujui' => Reschedule::STATUS_DISETUJUI,
        'ditolak' => Reschedule::STATUS_DITOLAK,
        'semua' => null,
    ];

    public function index(Request $request): View
    {
        $tab = $request->query('status', 'menunggu');
        if (! array_key_exists($tab, self::TAB)) {
            $tab = 'menunggu';
        }

        $permintaan = Reschedule::with([
            'pesanan:id_pesanan,kode_pesanan,nama_pemesan,status_pesanan',
            'pengguna:id_pengguna,nama_pengguna,email,no_telepon',
            'admin:id_pengguna,nama_pengguna',
            'detail.lapangan:id_lapangan,nama_lapangan',
        ])
            ->when(self::TAB[$tab], fn($q, $status) => $q->where('status', $status))
            ->orderBy($tab === 'menunggu' ? 'tanggal_pengajuan' : 'id_reschedule', $tab === 'menunggu' ? 'asc' : 'desc')
            ->paginate(10)
            ->withQueryString();

        $jumlahMenunggu = Reschedule::where('status', Reschedule::STATUS_MENUNGGU)->count();

        return view('admin.reschedule.index', compact('permintaan', 'tab', 'jumlahMenunggu'));
    }

    public function setujui(Reschedule $reschedule): RedirectResponse
    {
        try {
            $hasil = DB::transaction(function () use ($reschedule) {
                $r = Reschedule::lockForUpdate()->findOrFail($reschedule->id_reschedule);

                if ($r->status !== Reschedule::STATUS_MENUNGGU) {
                    return 'Permintaan ini sudah diproses sebelumnya.';
                }

                $p = Pesanan::lockForUpdate()->findOrFail($r->id_pesanan);
                if ($p->status_pesanan !== Pesanan::STATUS_TERVERIFIKASI) {
                    return 'Pesanan ' . $p->kode_pesanan . ' tidak lagi berstatus lunas, jadi reschedule tidak dapat disetujui.';
                }

                $rincian = $r->detail()->get();
                $ids = $rincian->pluck('id_detail_pesanan')->all();
                $sesi = DetailPesanan::whereIn('id_detail_pesanan', $ids)->lockForUpdate()->get()->keyBy('id_detail_pesanan');
                $namaLapangan = Lapangan::whereIn('id_lapangan', $rincian->pluck('id_lapangan'))->get()->keyBy('id_lapangan');

                foreach ($rincian as $rd) {
                    $d = $sesi[$rd->id_detail_pesanan] ?? null;
                    $lapangan = $namaLapangan[$rd->id_lapangan];
                    $mulaiBaru = Carbon::parse($rd->tanggal_baru . ' ' . $rd->jam_baru);

                    // Sesi lama harus masih sama seperti saat diajukan
                    if (! $d || ! $d->aktif || (int) $d->id_pesanan !== (int) $p->id_pesanan
                        || $d->tanggal_main !== $rd->tanggal_lama || $d->jam_mulai !== $rd->jam_lama) {
                        return 'Data sesi lama sudah berubah. Tolak permintaan ini dan minta pelanggan mengajukan ulang.';
                    }
                    if ($lapangan->status_lapangan !== 'aktif') {
                        return "{$lapangan->nama_lapangan} sedang nonaktif. Persetujuan dibatalkan.";
                    }
                    if ($mulaiBaru->lte(now())) {
                        return "Sesi baru {$lapangan->nama_lapangan} pada " . $mulaiBaru->translatedFormat('d M Y H:i')
                            . ' sudah lewat. Tolak permintaan ini.';
                    }

                    $bentrok = DetailPesanan::where('aktif', true)
                        ->where('id_lapangan', $rd->id_lapangan)
                        ->where('tanggal_main', $rd->tanggal_baru)
                        ->where('jam_mulai', $rd->jam_baru)
                        ->whereNotIn('id_detail_pesanan', $ids)
                        ->exists(); // sisipan baris baru tetap dijaga unique index uq_jadwal_aktif
                    if ($bentrok) {
                        return "Persetujuan gagal: sesi {$lapangan->nama_lapangan} pada " . $mulaiBaru->translatedFormat('d M Y')
                            . ' pukul ' . $mulaiBaru->format('H:i') . ' sudah terisi pesanan lain. Tolak permintaan ini dengan alasan yang jelas.';
                    }
                }

                // Lepas dulu sesi yang dipindah (sementara, di dalam transaksi) agar sesi yang saling bertukar jam
                // tidak melanggar uq_jadwal_aktif, lalu isi tanggal/jam baru dan aktifkan lagi.
                DetailPesanan::whereIn('id_detail_pesanan', $ids)->update(['aktif' => false]);
                foreach ($rincian as $rd) {
                    DetailPesanan::where('id_detail_pesanan', $rd->id_detail_pesanan)->update([
                        'tanggal_main' => $rd->tanggal_baru,
                        'jam_mulai' => $rd->jam_baru,
                        'aktif' => true,
                    ]);
                }

                $r->update([
                    'status' => Reschedule::STATUS_DISETUJUI,
                    'id_admin' => Auth::id(),
                    'tanggal_diproses' => now(),
                ]);

                return null;
            });
        } catch (UniqueConstraintViolationException) {
            // uq_jadwal_aktif: slot baru diambil pesanan lain tepat saat disetujui
            $hasil = 'Persetujuan gagal: salah satu sesi baru baru saja dipesan orang lain. Tolak permintaan ini dengan alasan yang jelas.';
        }

        return $hasil
            ? back()->with('galat', $hasil)
            : back()->with('sukses', 'Reschedule disetujui. Jadwal pesanan sudah dipindahkan.');
    }

    public function tolak(Request $request, Reschedule $reschedule): RedirectResponse
    {
        $data = $request->validate(
            ['alasan_tolak' => ['required', 'string', 'min:5', 'max:500']],
            [
                'alasan_tolak.required' => 'Alasan penolakan wajib diisi.',
                'alasan_tolak.min' => 'Alasan penolakan minimal 5 karakter.',
                'alasan_tolak.max' => 'Alasan penolakan maksimal 500 karakter.',
            ]
        );

        $berhasil = DB::transaction(function () use ($reschedule, $data) {
            $r = Reschedule::lockForUpdate()->findOrFail($reschedule->id_reschedule);

            if ($r->status !== Reschedule::STATUS_MENUNGGU) {
                return false;
            }

            $r->update([
                'status' => Reschedule::STATUS_DITOLAK,
                'alasan_tolak' => trim($data['alasan_tolak']),
                'id_admin' => Auth::id(),
                'tanggal_diproses' => now(),
            ]);

            return true;
        });

        return $berhasil
            ? back()->with('sukses', 'Permintaan reschedule ditolak. Jadwal lama tetap berlaku.')
            : back()->with('galat', 'Permintaan ini sudah diproses sebelumnya.');
    }
}
