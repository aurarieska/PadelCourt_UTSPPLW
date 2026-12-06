@extends('layouts.admin')

@section('title', 'Jadwal')

{{-- Jadwal per lapangan: filter tanggal + lapangan, baris = jam 08:00 s.d. 21:00 --}}
@section('content')
@php
    // Status yang bisa muncul pada sesi aktif. Warna sama dengan partials/status-badge.
    $legenda = [
        'menunggu pembayaran' => ['Menunggu Pembayaran', 'bg-sky-100 text-sky-700', 'bg-sky-50/60'],
        'terverifikasi' => ['Lunas', 'bg-emerald-100 text-emerald-700', 'bg-emerald-50/60'],
        'selesai' => ['Selesai', 'bg-slate-100 text-slate-600', 'bg-slate-50'],
    ];
    $idLapangan = $lapangan?->id_lapangan;
    $sebelum = $tanggal->copy()->subDay()->toDateString();
    $sesudah = $tanggal->copy()->addDay()->toDateString();
@endphp

<div class="flex flex-wrap items-start justify-between gap-4">
    <div>
        <h1 class="text-3xl font-extrabold text-slate-900">Jadwal Lapangan</h1>
        <p class="mt-1 text-sm text-slate-500">
            {{ $tanggal->translatedFormat('l, d F Y') }}
            @if ($lapangan) &middot; {{ $lapangan->nama_lapangan }} &middot; {{ $terisi->count() }} dari {{ count($jamSesi) }} sesi terisi @endif
        </p>
    </div>

    {{-- Filter: lapangan + tanggal --}}
    <div class="flex flex-wrap items-center gap-2">
        <form method="GET" action="{{ route('admin.jadwal.index') }}" class="flex flex-wrap items-center gap-2">
            <label class="flex items-center gap-2 rounded-xl bg-white px-4 py-2 shadow-sm">
                <i data-lucide="trophy" class="h-4 w-4 text-teal-700"></i>
                <select name="lapangan" onchange="this.form.submit()" aria-label="Pilih lapangan"
                    class="bg-transparent text-sm font-semibold outline-none" @disabled($daftarLapangan->isEmpty())>
                    @forelse ($daftarLapangan as $l)
                    <option value="{{ $l->id_lapangan }}" @selected($l->id_lapangan === $idLapangan)>{{ $l->nama_lapangan }}</option>
                    @empty
                    <option>Belum ada lapangan aktif</option>
                    @endforelse
                </select>
            </label>

            <a href="{{ route('admin.jadwal.index', ['tanggal' => $sebelum, 'lapangan' => $idLapangan]) }}" title="Hari sebelumnya"
                class="flex h-10 w-10 items-center justify-center rounded-xl bg-white shadow-sm hover:bg-slate-100">
                <i data-lucide="chevron-left" class="h-4 w-4"></i>
            </a>
            <label class="flex items-center gap-2 rounded-xl bg-white px-4 py-2 shadow-sm">
                <i data-lucide="calendar" class="h-4 w-4 text-teal-700"></i>
                <input type="date" name="tanggal" value="{{ $tgl }}" onchange="this.form.submit()"
                    class="bg-transparent text-sm font-semibold outline-none" aria-label="Pilih tanggal">
            </label>
            <a href="{{ route('admin.jadwal.index', ['tanggal' => $sesudah, 'lapangan' => $idLapangan]) }}" title="Hari berikutnya"
                class="flex h-10 w-10 items-center justify-center rounded-xl bg-white shadow-sm hover:bg-slate-100">
                <i data-lucide="chevron-right" class="h-4 w-4"></i>
            </a>
        </form>

        @unless ($tanggal->isToday())
        <a href="{{ route('admin.jadwal.index', ['lapangan' => $idLapangan]) }}"
            class="rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">Hari ini</a>
        @endunless
    </div>
</div>

{{-- Legenda warna status --}}
<div class="mt-6 flex flex-wrap items-center gap-3 rounded-2xl bg-white px-5 py-4 text-xs shadow-sm">
    <span class="font-semibold text-slate-500">Keterangan:</span>
    @foreach ($legenda as [$label, $badge])
    <span class="rounded-full px-3 py-1 font-semibold {{ $badge }}">{{ $label }}</span>
    @endforeach
    <span class="rounded-full border border-dashed border-slate-300 px-3 py-1 font-semibold text-slate-400">Kosong</span>
</div>

@if (! $lapangan)
<div class="mt-6 rounded-2xl bg-white px-6 py-12 text-center text-sm text-slate-400 shadow-sm">
    Belum ada lapangan berstatus aktif.
</div>
@else
<div class="mt-4 overflow-hidden rounded-2xl bg-white shadow-sm">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-100/70">
            <tr class="text-xs font-semibold text-slate-500">
                <th class="w-36 px-5 py-4">Jam</th>
                <th class="px-5 py-4">Pemesan</th>
                <th class="px-5 py-4">Kode Pesanan</th>
                <th class="px-5 py-4">Status</th>
                <th class="px-5 py-4 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($jamSesi as $jam)
            @php $d = $terisi[$jam] ?? null; @endphp
            @if ($d && $d->pesanan)
            <tr class="{{ $legenda[$d->pesanan->status_pesanan][2] ?? '' }}">
                <td class="whitespace-nowrap px-5 py-3 font-bold text-slate-700">
                    {{ $jam }} &ndash; {{ sprintf('%02d:00', (int) $jam + 1) }}
                </td>
                <td class="px-5 py-3">
                    <p class="font-bold text-slate-800">{{ $d->pesanan->nama_pemesan }}</p>
                    <p class="text-xs text-slate-500">
                        {{ $d->pesanan->no_telepon_pemesan }}
                        @if ($d->pesanan->jenis_pesanan === 'walk-in') &middot; Walk-in @endif
                    </p>
                </td>
                <td class="px-5 py-3 font-semibold text-slate-700">{{ $d->pesanan->kode_pesanan }}</td>
                <td class="px-5 py-3">@include('partials.status-badge', ['status' => $d->pesanan->status_pesanan])</td>
                <td class="px-5 py-3 text-right">
                    <a href="{{ route('admin.pesanan.show', $d->pesanan) }}" class="text-xs font-semibold text-teal-700 hover:underline">Detail</a>
                </td>
            </tr>
            @else
            <tr>
                <td class="whitespace-nowrap px-5 py-3 font-bold text-slate-700">
                    {{ $jam }} &ndash; {{ sprintf('%02d:00', (int) $jam + 1) }}
                </td>
                <td colspan="4" class="px-5 py-3">
                    <span class="inline-block rounded-full border border-dashed border-slate-300 px-3 py-1 text-xs font-semibold text-slate-400">Kosong</span>
                </td>
            </tr>
            @endif
            @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
