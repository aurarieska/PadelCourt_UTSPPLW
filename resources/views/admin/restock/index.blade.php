@extends('layouts.admin')

@section('title', 'Kelola Stok')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-extrabold">Kelola Stok</h1>
        <p class="mt-1 text-sm text-slate-500">Riwayat stok masuk (restock) dan stok keluar (penjualan alat).</p>
    </div>
    <a href="{{ route('admin.restock.create', array_filter(['alat' => $idAlat])) }}"
        class="rounded-xl bg-teal-700 px-5 py-3 text-sm font-semibold text-white hover:bg-teal-800">+ Tambah Stok</a>
</div>

{{-- Filter alat + jenis --}}
<form method="GET" action="{{ route('admin.restock.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
    <label class="flex items-center gap-2 rounded-xl bg-white px-4 py-2 shadow-sm">
        <i data-lucide="package" class="h-4 w-4 text-teal-700"></i>
        <select name="alat" onchange="this.form.submit()" aria-label="Filter alat" class="bg-transparent text-sm font-semibold outline-none">
            <option value="">Semua alat</option>
            @foreach ($daftarAlat as $a)
            <option value="{{ $a->id_alat }}" @selected($a->id_alat === $idAlat)>{{ $a->nama_alat }} (stok {{ $a->stok }})</option>
            @endforeach
        </select>
    </label>
    <label class="flex items-center gap-2 rounded-xl bg-white px-4 py-2 shadow-sm">
        <i data-lucide="arrow-up-down" class="h-4 w-4 text-teal-700"></i>
        <select name="jenis" onchange="this.form.submit()" aria-label="Filter jenis" class="bg-transparent text-sm font-semibold outline-none">
            <option value="">Masuk &amp; keluar</option>
            <option value="masuk" @selected($jenis === 'masuk')>Stok masuk (restock)</option>
            <option value="keluar" @selected($jenis === 'keluar')>Stok keluar (penjualan)</option>
        </select>
    </label>
    @if ($idAlat || $jenis)
    <a href="{{ route('admin.restock.index') }}" class="text-sm font-semibold text-teal-700 hover:underline">Reset</a>
    @endif
</form>

<div class="overflow-hidden rounded-2xl bg-white shadow-sm">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-100 text-xs uppercase text-slate-500">
            <tr>
                <th class="px-5 py-3">Waktu</th>
                <th class="px-5 py-3">Alat</th>
                <th class="px-5 py-3">Keterangan</th>
                <th class="px-5 py-3 text-center">Stok Masuk</th>
                <th class="px-5 py-3 text-center">Stok Keluar</th>
                <th class="px-5 py-3 text-center" title="Stok alat setelah transaksi pada baris ini">Stok Saat Ini</th>
                <th class="px-5 py-3">Admin</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($mutasi as $m)
            <tr class="border-t border-slate-100">
                <td class="whitespace-nowrap px-5 py-3">{{ \Carbon\Carbon::parse($m->waktu)->format('d M Y H:i') }}</td>
                <td class="px-5 py-3 font-semibold">{{ $m->nama_alat }}</td>
                <td class="px-5 py-3 text-slate-600">
                    @if ($m->jenis === 'masuk')
                        Restock{{ $m->catatan ? ' · ' . $m->catatan : '' }}
                    @else
                        <a href="{{ route('admin.penjualan.show', $m->id_penjualan) }}" class="font-semibold text-teal-700 hover:underline">Penjualan #{{ $m->id_penjualan }}</a>
                        @if ($m->kode_pesanan) · {{ $m->kode_pesanan }} @endif
                    @endif
                </td>
                <td class="px-5 py-3 text-center font-semibold text-emerald-700">{{ $m->stok_masuk > 0 ? '+' . $m->stok_masuk : '-' }}</td>
                <td class="px-5 py-3 text-center font-semibold text-red-600">{{ $m->stok_keluar > 0 ? '-' . $m->stok_keluar : '-' }}</td>
                <td class="px-5 py-3 text-center font-bold">{{ $m->stok_setelah }}</td>
                <td class="px-5 py-3">{{ $m->nama_admin }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-5 py-8 text-center text-slate-500">Belum ada riwayat stok.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<p class="mt-3 text-xs text-slate-500">Stok Saat Ini = stok alat setelah transaksi pada baris tersebut. Baris paling atas tiap alat sama dengan stok alat sekarang.</p>

<div class="mt-4">{{ $mutasi->links() }}</div>
@endsection
