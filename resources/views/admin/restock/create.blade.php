@extends('layouts.admin')

@section('title', 'Tambah Stok')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-extrabold">Tambah Stok</h1>
        <p class="mt-1 text-sm text-slate-500">Catat barang masuk (restock). Stok alat langsung bertambah.</p>
    </div>
    <a href="{{ route('admin.restock.index') }}" class="text-sm font-semibold text-teal-700 hover:underline">&larr; Kembali</a>
</div>

<form method="POST" action="{{ route('admin.restock.store') }}" class="max-w-xl rounded-2xl bg-white p-8 shadow-sm">
    @csrf

    <label for="id_alat" class="text-sm font-semibold">Alat <span class="text-red-500">*</span></label>
    <select id="id_alat" name="id_alat" class="mt-2 w-full rounded-xl border bg-slate-50 px-4 py-3 text-sm {{ $errors->has('id_alat') ? 'border-red-500' : 'border-slate-200' }}">
        <option value="">Pilih alat</option>
        @foreach ($daftarAlat as $a)
            <option value="{{ $a->id_alat }}" @selected(old('id_alat', $dipilih) == $a->id_alat)>{{ $a->nama_alat }} (stok {{ $a->stok }})</option>
        @endforeach
    </select>
    @error('id_alat') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

    <label for="jumlah" class="mt-6 block text-sm font-semibold">Jumlah Masuk <span class="text-red-500">*</span></label>
    <input id="jumlah" type="number" min="1" name="jumlah" value="{{ old('jumlah') }}"
           class="mt-2 w-full rounded-xl border bg-slate-50 px-4 py-3 text-sm {{ $errors->has('jumlah') ? 'border-red-500' : 'border-slate-200' }}">
    @error('jumlah') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

    <label for="catatan" class="mt-6 block text-sm font-semibold">Catatan (misalnya pemasok)</label>
    <input id="catatan" type="text" name="catatan" value="{{ old('catatan') }}"
           class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm">
    @error('catatan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

    <div class="mt-8 flex justify-end gap-3">
        <a href="{{ route('admin.restock.index') }}" class="rounded-xl bg-slate-100 px-6 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-200">Batal</a>
        <button type="submit" class="rounded-xl bg-teal-700 px-6 py-3 text-sm font-semibold text-white hover:bg-teal-800">Simpan</button>
    </div>
</form>
@endsection
