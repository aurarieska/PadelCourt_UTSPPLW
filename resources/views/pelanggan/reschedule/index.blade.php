@extends('layouts.pelanggan')

@section('title', 'Reschedule Saya')

{{-- Daftar permintaan reschedule milik pelanggan --}}
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-extrabold">Reschedule Saya</h1>
        <p class="mt-1 text-sm text-slate-500">Ajukan reschedule dari halaman detail pesanan yang sudah lunas (paling lambat H-1).</p>
    </div>
    <a href="{{ route('pelanggan.pesanan.index') }}" class="text-sm font-semibold text-teal-700 hover:underline">Lihat pesanan saya &rarr;</a>
</div>

<div class="space-y-4">
    @forelse ($permintaan as $r)
    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <a href="{{ route('pelanggan.pesanan.show', $r->id_pesanan) }}" class="font-bold text-teal-800 hover:underline">{{ $r->pesanan->kode_pesanan }}</a>
                <p class="text-xs text-slate-500">Diajukan {{ $r->tanggal_pengajuan->translatedFormat('d M Y, H:i') }}</p>
            </div>
            @include('partials.badge-reschedule', ['status' => $r->status])
        </div>

        <div class="mt-3 space-y-1 text-sm">
            @foreach ($r->detail as $rd)
            <p>
                <span class="font-semibold">{{ $rd->lapangan->nama_lapangan }}:</span>
                <span class="text-slate-500 line-through">{{ $rd->labelLama() }}</span> &rarr;
                <span class="font-semibold text-teal-800">{{ $rd->labelBaru() }}</span>
            </p>
            @endforeach
        </div>

        <p class="mt-3 text-xs text-slate-600">Alasan Anda: {{ $r->alasan }}</p>
        @if ($r->status === 'ditolak')
        <div class="mt-3 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-600">
            <strong>Ditolak:</strong> {{ $r->alasan_tolak }}
            <span class="block text-xs">Jadwal lama tetap berlaku. Anda boleh mengajukan reschedule lagi selama masih H-1.</span>
        </div>
        @elseif ($r->status === 'disetujui')
        <div class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">Disetujui. Jadwal pesanan sudah dipindahkan.</div>
        @else
        <div class="mt-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-700">Menunggu persetujuan admin. Jadwal lama tetap berlaku sampai disetujui.</div>
        @endif
    </div>
    @empty
    <div class="rounded-2xl bg-white px-6 py-12 text-center text-sm text-slate-500 shadow-sm">Belum ada permintaan reschedule.</div>
    @endforelse
</div>

<div class="mt-4">{{ $permintaan->links() }}</div>
@endsection
