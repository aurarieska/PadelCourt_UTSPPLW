<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Pesanan;
use App\Models\Reschedule;
use App\Models\RescheduleDetail;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Reschedule oleh pelanggan.
 * Aturan (bagian C): pesanan milik sendiri, status terverifikasi (lunas), kuota 1x (yang ditolak tidak dihitung),
 * batas H-1, lapangan tetap, 1 sesi tetap 1 sesi, harga tidak berubah, alasan wajib.
 * Slot baru TIDAK dikunci selama menunggu; dicek ulang saat admin menyetujui.
 */
class RescheduleController extends Controller
{
    public function index(): View
    {
        $permintaan = Reschedule::with(['pesanan:id_pesanan,kode_pesanan', 'detail.lapangan:id_lapangan,nama_lapangan'])
            ->where('id_pengguna', Auth::id())
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_reschedule')
            ->paginate(10);

        return view('pelanggan.reschedule.index', compact('permintaan'));
    }

    public function create(Pesanan $pesanan): View|RedirectResponse
    {
        $this->pastikanMilikSaya($pesanan);

        if ($alasan = $pesanan->alasanTidakBisaReschedule()) {
            return redirect()->route('pelanggan.pesanan.show', $pesanan)->with('galat', $alasan);
        }

        $sesi = $pesanan->detail()->with('lapangan')->where('aktif', true)
            ->orderBy('tanggal_main')->orderBy('jam_mulai')->get();

        return view('pelanggan.reschedule.create', [
            'pesanan' => $pesanan,
            'sesi' => $sesi,
            'jamSesi' => DetailPesanan::jamSesi(),
            'besok' => today()->addDay()->toDateString(),
        ]);
    }

    // Jam yang sudah terisi pada lapangan + tanggal (untuk menonaktifkan pilihan di form)
    public function ketersediaan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_lapangan' => ['required', 'integer', 'exists:lapangan,id_lapangan'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ]);

        $terisi = DetailPesanan::where('aktif', true)
            ->where('id_lapangan', $data['id_lapangan'])
            ->where('tanggal_main', $data['tanggal'])
            ->pluck('jam_mulai')
            ->map(fn($jam) => substr($jam, 0, 5))
            ->values();

        $lewat = collect(DetailPesanan::jamSesi())
            ->filter(fn($jam) => Carbon::parse($data['tanggal'] . ' ' . $jam)->lte(now()))
            ->values();

        return response()->json(['terisi' => $terisi, 'lewat' => $lewat]);
    }

    public function store(Request $request, Pesanan $pesanan): RedirectResponse
    {
        $this->pastikanMilikSaya($pesanan);

        $request->validate([
            'alasan' => ['required', 'string', 'min:10', 'max:500'],
            'sesi' => ['required', 'array'],
        ], [
            'alasan.required' => 'Alasan reschedule wajib diisi.',
            'alasan.min' => 'Alasan reschedule minimal 10 karakter.',
            'alasan.max' => 'Alasan reschedule maksimal 500 karakter.',
            'sesi.required' => 'Pilih minimal satu sesi yang ingin dipindah.',
        ]);

        // Hanya sesi yang dicentang "Pindahkan"
        $dipilih = collect($request->input('sesi'))
            ->filter(fn($s) => is_array($s) && ! empty($s['pindah']));

        if ($dipilih->isEmpty()) {
            throw ValidationException::withMessages(['sesi' => 'Pilih minimal satu sesi yang ingin dipindah.']);
        }

        Validator::make(['sesi' => $dipilih->all()], [
            'sesi.*.tanggal_baru' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'sesi.*.jam_baru' => ['required', Rule::in(DetailPesanan::jamSesi())],
        ], [
            'sesi.*.tanggal_baru.required' => 'Tanggal baru wajib dipilih untuk setiap sesi yang dipindah.',
            'sesi.*.tanggal_baru.date_format' => 'Format tanggal baru tidak valid.',
            'sesi.*.tanggal_baru.after_or_equal' => 'Tanggal baru tidak boleh sebelum hari ini.',
            'sesi.*.jam_baru.required' => 'Jam baru wajib dipilih untuk setiap sesi yang dipindah.',
            'sesi.*.jam_baru.in' => 'Jam baru harus antara 08:00 dan 21:00.',
        ])->validate();

        try {
            $hasil = DB::transaction(function () use ($request, $pesanan, $dipilih) {
                // Kunci pesanan agar dua kiriman bersamaan tidak sama-sama lolos cek kuota
                $p = Pesanan::lockForUpdate()->findOrFail($pesanan->id_pesanan);

                if ($alasan = $p->alasanTidakBisaReschedule()) {
                    return $alasan;
                }

                $ids = $dipilih->keys()->map(fn($id) => (int) $id)->all();
                $sesi = DetailPesanan::with('lapangan')
                    ->where('id_pesanan', $p->id_pesanan)
                    ->where('aktif', true)
                    ->whereIn('id_detail_pesanan', $ids)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_detail_pesanan');

                if ($sesi->count() !== count($ids)) {
                    return 'Ada sesi yang tidak valid. Muat ulang halaman lalu coba lagi.';
                }

                // C3: hari ini harus lebih kecil dari tanggal main paling awal di antara sesi yang dipindah
                $palingAwal = $sesi->min('tanggal_main');
                if (! today()->lt(Carbon::parse($palingAwal))) {
                    return 'Reschedule paling lambat diajukan H-1. Sesi tanggal '
                        . Carbon::parse($palingAwal)->translatedFormat('d M Y') . ' sudah tidak bisa dipindah.';
                }

                $slotBaru = [];
                foreach ($dipilih as $id => $s) {
                    $d = $sesi[(int) $id];
                    $jamBaru = $s['jam_baru'] . ':00';
                    $mulaiBaru = Carbon::parse($s['tanggal_baru'] . ' ' . $jamBaru);
                    $nama = $d->lapangan->nama_lapangan;

                    if ($d->lapangan->status_lapangan !== 'aktif') {
                        return "{$nama} sedang nonaktif, sesinya tidak dapat dipindah.";
                    }
                    if ($mulaiBaru->lte(now())) {
                        return "Sesi baru {$nama} pada " . $mulaiBaru->translatedFormat('d M Y H:i') . ' sudah lewat.';
                    }
                    if ($s['tanggal_baru'] === $d->tanggal_main && $jamBaru === $d->jam_mulai) {
                        return "Sesi baru {$nama} sama dengan sesi lama. Pilih tanggal atau jam lain.";
                    }

                    $kunci = $d->id_lapangan . '|' . $s['tanggal_baru'] . '|' . $jamBaru;
                    if (isset($slotBaru[$kunci])) {
                        return 'Dua sesi tidak boleh dipindah ke jam yang sama di lapangan yang sama.';
                    }
                    $slotBaru[$kunci] = true;

                    // Slot harus kosong (sesi milik pesanan ini yang ikut dipindah tidak dihitung)
                    $terisi = DetailPesanan::where('aktif', true)
                        ->where('id_lapangan', $d->id_lapangan)
                        ->where('tanggal_main', $s['tanggal_baru'])
                        ->where('jam_mulai', $jamBaru)
                        ->whereNotIn('id_detail_pesanan', $ids)
                        ->exists();
                    if ($terisi) {
                        return "Sesi {$nama} pada " . $mulaiBaru->translatedFormat('d M Y') . ' pukul '
                            . $mulaiBaru->format('H:i') . ' sudah terisi. Pilih jam lain.';
                    }
                }

                $reschedule = Reschedule::create([
                    'id_pesanan' => $p->id_pesanan,
                    'id_pengguna' => Auth::id(),
                    'alasan' => trim($request->input('alasan')),
                    'status' => Reschedule::STATUS_MENUNGGU,
                    'tanggal_pengajuan' => now(),
                ]);

                foreach ($dipilih as $id => $s) {
                    $d = $sesi[(int) $id];
                    RescheduleDetail::create([
                        'id_reschedule' => $reschedule->id_reschedule,
                        'id_detail_pesanan' => $d->id_detail_pesanan,
                        'id_lapangan' => $d->id_lapangan,
                        'tanggal_lama' => $d->tanggal_main,
                        'jam_lama' => $d->jam_mulai,
                        'tanggal_baru' => $s['tanggal_baru'],
                        'jam_baru' => $s['jam_baru'] . ':00',
                    ]);
                }

                return null;
            });
        } catch (UniqueConstraintViolationException) {
            // uq_reschedule_kuota: permintaan lain baru saja tersimpan
            $hasil = 'Pesanan ini sudah pernah mengajukan reschedule. Kuota reschedule hanya 1 kali per pesanan.';
        }

        if ($hasil) {
            return back()->withInput()->with('galat', $hasil);
        }

        return redirect()->route('pelanggan.reschedule.index')
            ->with('sukses', "Permintaan reschedule untuk pesanan {$pesanan->kode_pesanan} terkirim. Tunggu persetujuan admin.");
    }

    private function pastikanMilikSaya(Pesanan $pesanan): void
    {
        abort_unless((int) $pesanan->id_pengguna === (int) Auth::id(), 403);
    }
}
