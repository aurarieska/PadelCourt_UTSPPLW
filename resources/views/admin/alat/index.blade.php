@extends('layouts.admin')

@section('title', 'Alat')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <h1 class="text-2xl font-extrabold">Alat</h1>
    <a href="{{ route('admin.alat.create') }}" class="rounded-xl bg-teal-700 px-5 py-3 text-sm font-semibold text-white hover:bg-teal-800">+ Tambah Alat</a>
</div>

<form method="GET" class="mb-4 flex gap-2">
    <input type="text" name="cari" value="{{ $cari }}" placeholder="Cari nama alat..."
           class="w-72 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm outline-none focus:border-teal-600">
    <button class="rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white">Cari</button>
</form>

<div class="overflow-hidden rounded-2xl bg-white shadow-sm">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-100 text-xs uppercase text-slate-500">
            <tr><th class="px-5 py-3">Nama Alat</th><th class="px-5 py-3">Harga</th><th class="px-5 py-3">Stok</th><th class="px-5 py-3 text-right">Aksi</th></tr>
        </thead>
        <tbody>
        @forelse ($alat as $a)
            <tr class="border-t border-slate-100">
                <td class="px-5 py-3 font-semibold">{{ $a->nama_alat }}</td>
                <td class="px-5 py-3">Rp {{ number_format($a->harga, 0, ',', '.') }}</td>
                <td class="px-5 py-3">
                    <span class="{{ $a->stok <= 5 ? 'font-bold text-red-600' : '' }}">{{ $a->stok }}</span>
                    @if ($a->stok <= 5) <span class="ml-1 text-xs text-red-500">(menipis)</span> @endif
                </td>
                <td class="px-5 py-3">
                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('admin.alat.edit', $a) }}" class="font-semibold text-teal-700 hover:underline">Ubah</a>
                        <form method="POST" action="{{ route('admin.alat.destroy', $a) }}" onsubmit="return confirm('Hapus alat ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="font-semibold text-red-600 hover:underline">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $alat->links() }}</div>
@endsection
