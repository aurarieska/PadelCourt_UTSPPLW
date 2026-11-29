@extends('layouts.admin')

@section('title', 'Laporan')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <h1 class="text-2xl font-extrabold">Laporan Pendapatan {{ $tahun }}</h1>
    <form method="GET" class="flex gap-2">
        <input type="number" name="tahun" value="{{ $tahun }}" min="2020" max="2100"
               class="w-28 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm">
        <button class="rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white">Tampilkan</button>
    </form>
</div>

<div class="rounded-2xl bg-white p-6 shadow-sm">
    <h2 class="font-bold">Rekap per Bulan</h2>
    <table class="mt-3 w-full text-left text-sm">
        <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Bulan</th><th>Sewa Lapangan</th><th>Penjualan Alat</th><th class="text-right">Total</th></tr></thead>
        <tbody>
        @foreach ($rekap as $r)
            <tr class="border-t border-slate-100">
                <td class="py-2">{{ $r['bulan'] }}</td>
                <td>Rp {{ number_format($r['lapangan'], 0, ',', '.') }}</td>
                <td>Rp {{ number_format($r['alat'], 0, ',', '.') }}</td>
                <td class="text-right font-semibold">Rp {{ number_format($r['total'], 0, ',', '.') }}</td>
            </tr>
        @endforeach
        <tr class="border-t-2 border-slate-300 font-extrabold">
            <td class="py-2">Total</td>
            <td>Rp {{ number_format($rekap->sum('lapangan'), 0, ',', '.') }}</td>
            <td>Rp {{ number_format($rekap->sum('alat'), 0, ',', '.') }}</td>
            <td class="text-right">Rp {{ number_format($rekap->sum('total'), 0, ',', '.') }}</td>
        </tr>
        </tbody>
    </table>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <div class="rounded-2xl bg-white p-6 shadow-sm">
        <h2 class="font-bold">Pendapatan per Lapangan</h2>
        <table class="mt-3 w-full text-left text-sm">
            <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Lapangan</th><th>Sesi</th><th class="text-right">Pendapatan</th></tr></thead>
            <tbody>
            @forelse ($perLapangan as $l)
                <tr class="border-t border-slate-100"><td class="py-2">{{ $l->nama_lapangan }}</td><td>{{ $l->jumlah_sesi }}</td><td class="text-right">Rp {{ number_format($l->pendapatan, 0, ',', '.') }}</td></tr>
            @empty
                <tr><td colspan="3" class="py-6 text-center text-slate-500">Belum ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="rounded-2xl bg-white p-6 shadow-sm">
        <h2 class="font-bold">Penjualan per Alat</h2>
        <table class="mt-3 w-full text-left text-sm">
            <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Alat</th><th>Terjual</th><th class="text-right">Pendapatan</th></tr></thead>
            <tbody>
            @forelse ($perAlat as $a)
                <tr class="border-t border-slate-100"><td class="py-2">{{ $a->nama_alat }}</td><td>{{ $a->terjual }}</td><td class="text-right">Rp {{ number_format($a->pendapatan, 0, ',', '.') }}</td></tr>
            @empty
                <tr><td colspan="3" class="py-6 text-center text-slate-500">Belum ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
