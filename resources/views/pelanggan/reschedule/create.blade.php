@extends('layouts.pelanggan')

@section('title', 'Ajukan Reschedule ' . $pesanan->kode_pesanan)

{{-- Form pengajuan reschedule --}}
@section('content')
<a href="{{ route('pelanggan.pesanan.show', $pesanan) }}" class="text-sm font-semibold text-teal-700 hover:underline">&larr; Kembali ke pesanan</a>

<h1 class="mt-4 text-2xl font-extrabold">Ajukan Reschedule</h1>
<p class="mt-1 text-sm text-slate-600">
    Pesanan <strong>{{ $pesanan->kode_pesanan }}</strong>. Centang sesi yang ingin dipindah, lalu pilih tanggal dan jam baru yang masih kosong.
</p>

<div class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-xs text-amber-800">
    <p>&bull; Lapangan tetap dan durasi sama (1 sesi tetap 1 sesi). Harga tidak berubah.</p>
    <p>&bull; Hanya sesi yang tanggal mainnya paling cepat besok (H-1) yang bisa dipindah.</p>
    <p>&bull; Kuota 1 kali per pesanan. Jadwal baru belum dikunci sampai admin menyetujui.</p>
</div>

<form method="POST" action="{{ route('pelanggan.reschedule.store', $pesanan) }}" class="mt-6 space-y-4">
    @csrf

    @foreach ($sesi as $d)
    @php
        $bisa = \Carbon\Carbon::parse($d->tanggal_main)->gt(today());
        $lama = old("sesi.{$d->id_detail_pesanan}");
    @endphp
    <div class="baris-sesi rounded-2xl bg-white p-5 shadow-sm {{ $bisa ? '' : 'opacity-60' }}" data-lapangan="{{ $d->id_lapangan }}">
        <label class="flex items-start gap-3">
            <input type="checkbox" name="sesi[{{ $d->id_detail_pesanan }}][pindah]" value="1"
                class="cek-pindah mt-1 h-4 w-4 accent-teal-700" @disabled(! $bisa) @checked(! empty($lama['pindah']))>
            <span>
                <span class="block font-bold">{{ $d->lapangan->nama_lapangan }}</span>
                <span class="block text-sm text-slate-600">
                    Jadwal sekarang: {{ \App\Models\RescheduleDetail::label($d->tanggal_main, $d->jam_mulai) }}
                </span>
                @unless ($bisa)
                <span class="block text-xs font-semibold text-red-600">Sudah melewati batas H-1, tidak bisa dipindah.</span>
                @endunless
            </span>
        </label>

        @if ($bisa)
        <div class="isian-baru mt-4 grid gap-3 sm:grid-cols-2 {{ empty($lama['pindah']) ? 'hidden' : '' }}">
            <label class="text-sm">
                <span class="font-semibold">Tanggal baru</span>
                <input type="date" name="sesi[{{ $d->id_detail_pesanan }}][tanggal_baru]" min="{{ today()->toDateString() }}"
                    value="{{ $lama['tanggal_baru'] ?? $besok }}"
                    class="input-tanggal mt-1 w-full rounded-xl border border-slate-200 px-4 py-2">
            </label>
            <label class="text-sm">
                <span class="font-semibold">Jam baru</span>
                <select name="sesi[{{ $d->id_detail_pesanan }}][jam_baru]" data-pilihan="{{ $lama['jam_baru'] ?? '' }}"
                    class="input-jam mt-1 w-full rounded-xl border border-slate-200 bg-white px-4 py-2">
                    <option value="">Pilih jam</option>
                    @foreach ($jamSesi as $jam)
                    <option value="{{ $jam }}" @selected(($lama['jam_baru'] ?? '') === $jam)>{{ $jam }} - {{ sprintf('%02d:00', (int) $jam + 1) }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        @endif
    </div>
    @endforeach

    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <label for="alasan" class="text-sm font-semibold">Alasan reschedule <span class="text-red-600">*</span></label>
        <textarea id="alasan" name="alasan" rows="3" maxlength="500" required
            class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-2 text-sm"
            placeholder="Contoh: ada acara keluarga mendadak pada tanggal tersebut.">{{ old('alasan') }}</textarea>
        <p class="mt-1 text-xs text-slate-500">Minimal 10 karakter, maksimal 500 karakter.</p>
    </div>

    <button class="rounded-xl bg-teal-700 px-6 py-3 text-sm font-semibold text-white hover:bg-teal-800">Kirim Permintaan</button>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const urlKetersediaan = @json(route('pelanggan.reschedule.ketersediaan'));

    async function muat(baris) {
        const tanggal = baris.querySelector('.input-tanggal');
        const jam = baris.querySelector('.input-jam');
        if (!tanggal || !jam || !tanggal.value) return;

        const url = urlKetersediaan + '?id_lapangan=' + baris.dataset.lapangan + '&tanggal=' + tanggal.value;
        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            const tertutup = new Set([...data.terisi, ...data.lewat]);
            for (const opsi of jam.options) {
                if (!opsi.value) continue;
                opsi.disabled = tertutup.has(opsi.value);
                opsi.textContent = opsi.value + ' - ' + String(parseInt(opsi.value) + 1).padStart(2, '0') + ':00'
                    + (data.terisi.includes(opsi.value) ? ' (terisi)' : data.lewat.includes(opsi.value) ? ' (lewat)' : '');
            }
            if (jam.selectedOptions[0] && jam.selectedOptions[0].disabled) jam.value = '';
        } catch (e) { /* validasi utama tetap di server */ }
    }

    document.querySelectorAll('.baris-sesi').forEach(function (baris) {
        const cek = baris.querySelector('.cek-pindah');
        const isian = baris.querySelector('.isian-baru');
        if (!isian) return;

        cek.addEventListener('change', function () {
            isian.classList.toggle('hidden', !cek.checked);
            if (cek.checked) muat(baris);
        });
        baris.querySelector('.input-tanggal').addEventListener('change', () => muat(baris));
        if (cek.checked) muat(baris);
    });
})();
</script>
@endpush
