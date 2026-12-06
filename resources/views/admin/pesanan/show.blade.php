@extends('layouts.admin')

@section('title', 'Detail Pesanan ' . $pesanan->kode_pesanan)

@section('content')
@php
$t = $pesanan->transaksi;
$berakhir = $pesanan->sudahBerakhir();
$akhirBermain = $pesanan->waktuSelesaiBermain();
$rescheduleMenunggu = $pesanan->reschedule->contains('status', 'menunggu');
$bisaSelesai = $berakhir && ! $rescheduleMenunggu;
@endphp

<a href="{{ route('admin.pesanan.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-teal-700">
    <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke daftar pesanan
</a>

<div class="mt-4 flex items-center justify-between">
    <h1 class="text-3xl font-extrabold text-slate-900">Detail Pesanan</h1>
    <span class="rounded-lg bg-white px-3 py-2 text-xs font-medium text-slate-500 shadow-sm">
        Dibuat pada {{ $pesanan->tanggal_pesan->translatedFormat('d M Y, H:i') }} WIB
    </span>
</div>

<div class="mt-6 grid grid-cols-2 gap-6">
    {{-- Rincian pesanan --}}
    <div class="rounded-2xl bg-white p-6 shadow-sm">
        <div class="flex items-center justify-between">
            <h2 class="flex items-center gap-2 font-bold"><i data-lucide="clipboard-list" class="h-4 w-4 text-teal-700"></i> Rincian Pesanan</h2>
            @include('partials.status-badge', ['status' => $pesanan->status_pesanan])
        </div>

        <div class="mt-4 grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-4 text-sm">
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Kode Pesanan</p>
                <p class="mt-1 font-bold">{{ $pesanan->kode_pesanan }}</p>
            </div>
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Jenis Pesanan</p>
                <p class="mt-1 font-bold">{{ $pesanan->jenis_pesanan === 'walk-in' ? 'Walk-in' : 'Daring' }}</p>
            </div>
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Customer</p>
                <p class="mt-1 font-bold">{{ $pesanan->nama_pemesan }}</p>
            </div>
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">No. HP</p>
                <p class="mt-1 font-bold">{{ $pesanan->no_telepon_pemesan }}</p>
            </div>
        </div>

        <p class="mt-5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">
            Sesi lapangan dipilih ({{ $pesanan->detail->count() }})
        </p>
        <div class="mt-2 space-y-2">
            @foreach ($pesanan->detail->sortBy(fn ($d) => $d->tanggal_main . $d->jam_mulai) as $d)
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 {{ $d->aktif ? '' : 'opacity-60' }}">
                <div>
                    <p class="text-sm font-bold">{{ $d->lapangan->nama_lapangan }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ \Carbon\Carbon::parse($d->tanggal_main)->translatedFormat('d M Y') }}
                        · {{ substr($d->jam_mulai, 0, 5) }} - {{ \Carbon\Carbon::parse($d->jam_mulai)->addHour()->format('H:i') }}
                        @unless ($d->aktif) · jadwal dilepas @endunless
                    </p>
                </div>
                <p class="font-bold text-teal-800">Rp{{ number_format($d->harga_satuan, 0, ',', '.') }}</p>
            </div>
            @endforeach
        </div>

        <div class="mt-4 flex items-center justify-between rounded-xl bg-teal-50 px-5 py-4">
            <div>
                <p class="font-bold">Total Harga</p>
                <p class="text-xs text-slate-500">{{ $pesanan->detail->count() }} sesi</p>
            </div>
            <p class="text-2xl font-extrabold text-teal-800">Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</p>
        </div>
    </div>

    {{-- Pembayaran + aksi --}}
    <div class="space-y-6">
        <div class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="flex items-center gap-2 font-bold"><i data-lucide="wallet" class="h-4 w-4 text-teal-700"></i> Pembayaran</h2>

            {{-- ===== Midtrans (bukti bayar & "Diverifikasi Oleh" dihapus) ===== --}}
            @if ($t)
            <div class="mt-4 grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-4 text-sm">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Metode</p>
                    <p class="mt-1 font-bold">{{ $t->labelMetode() }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Jumlah Bayar</p>
                    <p class="mt-1 font-bold">Rp{{ number_format($t->jumlah_bayar, 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Tanggal Bayar</p>
                    <p class="mt-1 font-bold">{{ $t->tanggal_bayar->translatedFormat('d M Y, H:i') }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Dicatat Oleh</p>
                    <p class="mt-1 font-bold">{{ $t->admin->nama_pengguna ?? ($t->metode_pembayaran === 'midtrans' ? 'Otomatis (Midtrans)' : '-') }}</p>
                </div>
                @if ($t->id_transaksi_midtrans)
                <div class="col-span-2">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">ID Transaksi Midtrans</p>
                    <p class="mt-1 break-all font-mono text-xs font-semibold">{{ $t->id_transaksi_midtrans }}</p>
                </div>
                @endif
            </div>
            @elseif ($pesanan->status_pesanan === 'menunggu pembayaran')
            <div class="mt-4 rounded-xl bg-sky-50 px-4 py-6 text-center text-sm text-sky-700">
                Menunggu pelanggan membayar lewat Midtrans
                @if ($pesanan->batas_bayar) (batas {{ $pesanan->batas_bayar->translatedFormat('d M Y, H:i') }} WIB) @endif.
            </div>
            @else
            <div class="mt-4 rounded-xl bg-slate-50 px-4 py-6 text-center text-sm text-slate-400">
                Tidak ada pembayaran untuk pesanan ini.
            </div>
            @endif
        </div>

        @if ($pesanan->reschedule->isNotEmpty())
        <div class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="flex items-center gap-2 font-bold"><i data-lucide="calendar-clock" class="h-4 w-4 text-teal-700"></i> Riwayat Reschedule</h2>
            <div class="mt-4 space-y-3">
                @foreach ($pesanan->reschedule->sortByDesc('id_reschedule') as $r)
                <div class="rounded-xl bg-slate-50 p-4 text-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-xs text-slate-500">Diajukan {{ $r->tanggal_pengajuan->translatedFormat('d M Y, H:i') }}</p>
                        @include('partials.badge-reschedule', ['status' => $r->status])
                    </div>
                    @foreach ($r->detail as $rd)
                    <p class="mt-2 text-xs"><span class="text-slate-500 line-through">{{ $rd->labelLama() }}</span> &rarr; <span class="font-semibold">{{ $rd->labelBaru() }}</span></p>
                    @endforeach
                    <p class="mt-2 text-xs text-slate-600">Alasan: {{ $r->alasan }}</p>
                    @if ($r->alasan_tolak)
                    <p class="mt-1 text-xs text-red-600">Alasan penolakan: {{ $r->alasan_tolak }}</p>
                    @endif
                    @if ($r->status === 'menunggu')
                    <a href="{{ route('admin.reschedule.index') }}" class="mt-2 inline-block text-xs font-semibold text-teal-700 hover:underline">Proses di Kelola Reschedule &rarr;</a>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Catatan pembatalan --}}
        @if ($pesanan->status_pesanan === 'batal')
        <div class="rounded-2xl border border-red-200 bg-red-50 p-6">
            <p class="text-sm font-bold text-red-700">
                {{ match ($pesanan->alasan_batal) {
                            'pelanggan' => 'Dibatalkan oleh pelanggan',
                            'ditolak' => 'Pembayaran ditolak / gagal',
                            'kedaluwarsa' => 'Melewati batas waktu pembayaran',
                            default => 'Pesanan dibatalkan',
                        } }}
            </p>
            @if ($pesanan->catatan_batal)
            <p class="mt-2 text-sm text-red-600">{{ $pesanan->catatan_batal }}</p>
            @endif
        </div>
        @endif

        {{-- Tandai selesai (KF-30) --}}
        @if ($pesanan->status_pesanan === 'terverifikasi')
        <div class="rounded-2xl bg-white p-6 shadow-sm">
            <form method="POST" action="{{ route('admin.pesanan.selesai', $pesanan) }}"
                onsubmit="return confirm('Tandai pesanan {{ $pesanan->kode_pesanan }} sebagai selesai?')">
                @csrf
                @method('PATCH')
                <button type="submit" @disabled(! $bisaSelesai)
                    class="flex w-full items-center justify-center gap-2 rounded-xl py-3 text-sm font-bold
                                       {{ $bisaSelesai ? 'bg-teal-700 text-white hover:bg-teal-800' : 'cursor-not-allowed bg-slate-200 text-slate-400' }}">
                    <i data-lucide="circle-check" class="h-4 w-4"></i> Tandai Selesai
                </button>
            </form>
            @if ($rescheduleMenunggu)
            <p class="mt-3 text-center text-xs font-semibold text-amber-600">
                Ada permintaan reschedule yang menunggu. Proses dulu di menu Kelola Reschedule.
            </p>
            @endif
            @unless ($berakhir)
            <p class="mt-3 text-center text-xs text-slate-500">
                Aktif setelah seluruh waktu bermain berakhir
                ({{ $akhirBermain->translatedFormat('d M Y, H:i') }} WIB).
            </p>
            @endunless
            {{-- Tombol jual alat (dari paket Anggota 3) --}}
            <a href="{{ route('admin.penjualan.create', ['kode' => $pesanan->kode_pesanan]) }}"
            class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">Jual alat untuk pesanan ini</a>
        </div>
        @elseif ($pesanan->status_pesanan === 'selesai')
        <div class="rounded-2xl bg-slate-100 p-4 text-center text-sm font-semibold text-slate-500">
            Pesanan ini sudah selesai.
        </div>
        @endif
    </div>
</div>

{{-- Alat yang dijual dalam pesanan ini (selebar halaman, di bawah Rincian Pesanan & Pembayaran) --}}
@if ($penjualanAlat->isNotEmpty() || in_array($pesanan->status_pesanan, ['terverifikasi', 'selesai'], true))
@php $totalAlat = $penjualanAlat->sum('total_harga'); @endphp
<div class="mt-6 rounded-2xl bg-white p-6 shadow-sm">
    <div class="flex items-center justify-between">
        <h2 class="flex items-center gap-2 font-bold"><i data-lucide="shopping-bag" class="h-4 w-4 text-teal-700"></i> Alat yang Dijual</h2>
        <span class="text-xs font-semibold text-slate-500">{{ $penjualanAlat->count() }} transaksi</span>
    </div>

    @if ($penjualanAlat->isEmpty())
    <div class="mt-4 rounded-xl bg-slate-50 px-4 py-6 text-center text-sm text-slate-400">
        Belum ada alat yang dijual untuk pesanan ini.
    </div>
    @else
    <div class="mt-4 overflow-hidden rounded-xl border border-slate-100">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-100/70">
                <tr class="text-xs font-semibold text-slate-500">
                    <th class="px-4 py-3">Penjualan</th>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Admin</th>
                    <th class="px-4 py-3">Alat</th>
                    <th class="px-4 py-3 text-center">Jumlah</th>
                    <th class="px-4 py-3 text-right">Harga Satuan</th>
                    <th class="px-4 py-3 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($penjualanAlat as $pj)
                @foreach ($pj->detail as $dp)
                <tr>
                    {{-- Info penjualan hanya ditulis sekali per transaksi (sel digabung ke bawah) --}}
                    @if ($loop->first)
                    <td rowspan="{{ $pj->detail->count() }}" class="border-r border-slate-100 px-4 py-3 align-top">
                        <a href="{{ route('admin.penjualan.show', $pj) }}" class="font-semibold text-teal-700 hover:underline">#{{ $pj->id_penjualan }}</a>
                    </td>
                    <td rowspan="{{ $pj->detail->count() }}" class="whitespace-nowrap border-r border-slate-100 px-4 py-3 align-top text-slate-600">
                        {{ $pj->tanggal_jual->translatedFormat('d M Y, H:i') }}
                    </td>
                    <td rowspan="{{ $pj->detail->count() }}" class="border-r border-slate-100 px-4 py-3 align-top text-slate-600">
                        {{ $pj->admin->nama_pengguna ?? '-' }}
                    </td>
                    @endif
                    <td class="px-4 py-3 font-semibold">{{ $dp->alat->nama_alat ?? 'Alat terhapus' }}</td>
                    <td class="px-4 py-3 text-center">{{ $dp->jumlah }}</td>
                    <td class="px-4 py-3 text-right">Rp{{ number_format($dp->harga_satuan, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 text-right font-bold text-teal-800">Rp{{ number_format($dp->jumlah * $dp->harga_satuan, 0, ',', '.') }}</td>
                </tr>
                @endforeach
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-end gap-8 rounded-xl bg-teal-50 px-5 py-4 text-sm">
        <div class="text-right">
            <p class="text-xs text-slate-500">Total Alat</p>
            <p class="text-lg font-extrabold text-teal-800">Rp{{ number_format($totalAlat, 0, ',', '.') }}</p>
        </div>
        <div class="text-right">
            <p class="text-xs text-slate-500">Total Lapangan + Alat</p>
            <p class="text-lg font-extrabold text-slate-800">Rp{{ number_format($pesanan->total_harga + $totalAlat, 0, ',', '.') }}</p>
        </div>
    </div>
    @endif
</div>
@endif
@endsection
