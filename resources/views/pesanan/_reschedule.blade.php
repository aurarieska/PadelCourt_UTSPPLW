{{-- Bagian reschedule di halaman detail pesanan pelanggan --}}
@if ($pesanan->status_pesanan === 'terverifikasi' || $pesanan->reschedule->isNotEmpty())
<div class="mt-6 rounded-2xl bg-white p-6 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-bold">Reschedule</h2>
            <p class="mt-1 text-xs text-slate-500">Maksimal 1 kali per pesanan, paling lambat H-1. Lapangan dan harga tetap.</p>
        </div>
        @if ($pesanan->status_pesanan === 'terverifikasi' && ! ($alasanTidakBisaReschedule ?? null))
            <a href="{{ route('pelanggan.reschedule.create', $pesanan) }}"
                class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">Ajukan Reschedule</a>
        @endif
    </div>

    @if ($pesanan->status_pesanan === 'terverifikasi' && ($alasanTidakBisaReschedule ?? null) && $pesanan->reschedule->isEmpty())
        <p class="mt-3 text-sm text-slate-500">{{ $alasanTidakBisaReschedule ?? "" }}</p>
    @endif

    @foreach ($pesanan->reschedule->sortByDesc('id_reschedule') as $r)
    <div class="mt-4 rounded-xl bg-slate-50 p-4 text-sm">
        <div class="flex items-center justify-between">
            <p class="text-xs text-slate-500">Diajukan {{ $r->tanggal_pengajuan->translatedFormat('d M Y, H:i') }}</p>
            @include('partials.badge-reschedule', ['status' => $r->status])
        </div>
        @foreach ($r->detail as $rd)
            <p class="mt-2 text-xs"><span class="text-slate-500 line-through">{{ $rd->labelLama() }}</span> &rarr; <span class="font-semibold">{{ $rd->labelBaru() }}</span></p>
        @endforeach
        <p class="mt-2 text-xs text-slate-600">Alasan Anda: {{ $r->alasan }}</p>
        @if ($r->status === 'ditolak')
            <p class="mt-1 text-xs font-semibold text-red-600">Alasan penolakan: {{ $r->alasan_tolak }}</p>
        @endif
    </div>
    @endforeach
</div>
@endif
