@extends('layouts.admin')

@section('title', 'Penjualan Baru')

@section('content')
@php $baris = old('items', [['id_alat' => '', 'jumlah' => 1]]); @endphp

<div class="mb-6 flex items-center justify-between">
    <h1 class="text-2xl font-extrabold">Penjualan Alat Baru</h1>
    <a href="{{ route('admin.penjualan.index') }}" class="text-sm font-semibold text-teal-700 hover:underline">&larr; Kembali</a>
</div>

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
        @foreach ($errors->all() as $e) <p>{{ $e }}</p> @endforeach
    </div>
@endif

<form method="POST" action="{{ route('admin.penjualan.store') }}" class="max-w-2xl rounded-2xl bg-white p-8 shadow-sm">
    @csrf

    <label for="kode_pesanan" class="text-sm font-semibold">Kode Pesanan (opsional)</label>
    <input id="kode_pesanan" type="text" name="kode_pesanan" value="{{ old('kode_pesanan', $kode) }}" placeholder="Kosongkan bila pembeli bukan dari pesanan lapangan"
           class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-teal-600">

    <p class="mt-6 text-sm font-semibold">Alat yang dijual</p>
    <div id="daftarBaris" class="mt-2 space-y-3">
        @foreach ($baris as $i => $b)
            <div class="baris flex items-center gap-3">
                <select name="items[{{ $i }}][id_alat]" class="flex-1 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm">
                    <option value="">Pilih alat</option>
                    @foreach ($daftarAlat as $a)
                        <option value="{{ $a->id_alat }}" @selected(($b['id_alat'] ?? '') == $a->id_alat)>{{ $a->nama_alat }} (stok {{ $a->stok }}, Rp {{ number_format($a->harga, 0, ',', '.') }})</option>
                    @endforeach
                </select>
                <input type="number" min="1" name="items[{{ $i }}][jumlah]" value="{{ $b['jumlah'] ?? 1 }}"
                       class="w-24 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm">
                <button type="button" onclick="hapusBaris(this)" class="text-sm font-semibold text-red-600 hover:underline">Hapus</button>
            </div>
        @endforeach
    </div>
    <button type="button" onclick="tambahBaris()" class="mt-3 text-sm font-semibold text-teal-700 hover:underline">+ Tambah alat</button>

    <div class="mt-8 flex justify-end gap-3">
        <a href="{{ route('admin.penjualan.index') }}" class="rounded-xl bg-slate-100 px-6 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-200">Batal</a>
        <button type="submit" class="rounded-xl bg-teal-700 px-6 py-3 text-sm font-semibold text-white hover:bg-teal-800">Simpan Penjualan</button>
    </div>
</form>

<template id="tplBaris">
    <div class="baris flex items-center gap-3">
        <select name="items[__I__][id_alat]" class="flex-1 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm">
            <option value="">Pilih alat</option>
            @foreach ($daftarAlat as $a)
                <option value="{{ $a->id_alat }}">{{ $a->nama_alat }} (stok {{ $a->stok }}, Rp {{ number_format($a->harga, 0, ',', '.') }})</option>
            @endforeach
        </select>
        <input type="number" min="1" name="items[__I__][jumlah]" value="1" class="w-24 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm">
        <button type="button" onclick="hapusBaris(this)" class="text-sm font-semibold text-red-600 hover:underline">Hapus</button>
    </div>
</template>
@endsection

@push('scripts')
<script>
    let idx = {{ count($baris) }};

    function tambahBaris() {
        const html = document.getElementById('tplBaris').innerHTML.replaceAll('__I__', idx++);
        document.getElementById('daftarBaris').insertAdjacentHTML('beforeend', html);
    }

    function hapusBaris(tombol) {
        if (document.querySelectorAll('#daftarBaris .baris').length > 1) {
            tombol.closest('.baris').remove();
        }
    }
</script>
@endpush
