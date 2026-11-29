@php $a = $alat ?? null; @endphp

<div>
    <label for="nama_alat" class="text-sm font-semibold">Nama Alat <span class="text-red-500">*</span></label>
    <input id="nama_alat" type="text" name="nama_alat" value="{{ old('nama_alat', $a->nama_alat ?? '') }}"
           placeholder="Contoh: Bola Padel"
           class="mt-2 w-full rounded-xl border bg-slate-50 px-4 py-3 text-sm outline-none focus:border-teal-600 {{ $errors->has('nama_alat') ? 'border-red-500' : 'border-slate-200' }}">
    @error('nama_alat') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
</div>

<div class="mt-6">
    <label for="harga" class="text-sm font-semibold">Harga Jual (Rp) <span class="text-red-500">*</span></label>
    <input id="harga" type="text" inputmode="numeric" name="harga"
           value="{{ old('harga', isset($a) ? number_format($a->harga, 0, ',', '.') : '') }}" placeholder="45.000"
           class="mt-2 w-full rounded-xl border bg-slate-50 px-4 py-3 text-sm outline-none focus:border-teal-600 {{ $errors->has('harga') ? 'border-red-500' : 'border-slate-200' }}">
    @error('harga') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
</div>

@if (! isset($a))
    <div class="mt-6">
        <label for="stok" class="text-sm font-semibold">Stok Awal <span class="text-red-500">*</span></label>
        <input id="stok" type="number" min="0" name="stok" value="{{ old('stok', 0) }}"
               class="mt-2 w-full rounded-xl border bg-slate-50 px-4 py-3 text-sm outline-none focus:border-teal-600 {{ $errors->has('stok') ? 'border-red-500' : 'border-slate-200' }}">
        @error('stok') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
@else
    <p class="mt-6 text-sm text-slate-500">Stok saat ini: <strong>{{ $a->stok }}</strong>. Stok berubah lewat menu Penjualan dan Restock.</p>
@endif
