@extends('layouts.admin')

@section('title', 'Penjualan Alat')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <h1 class="text-2xl font-extrabold">Penjualan Alat</h1>
    <a href="{{ route('admin.penjualan.create') }}" class="rounded-xl bg-teal-700 px-5 py-3 text-sm font-semibold text-white hover:bg-teal-800">+ Penjualan Baru</a>
</div>

<div class="overflow-hidden rounded-2xl bg-white shadow-sm">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-100 text-xs uppercase text-slate-500">
            <tr><th class="px-5 py-3">Waktu</th><th class="px-5 py-3">Pesanan</th><th class="px-5 py-3">Item</th><th class="px-5 py-3">Total</th><th class="px-5 py-3">Admin</th><th class="px-5 py-3"></th></tr>
        </thead>
        <tbody>
        @forelse ($penjualan as $p)
            <tr class="border-t border-slate-100">
                <td class="px-5 py-3">{{ $p->tanggal_jual->format('d M Y H:i') }}</td>
                <td class="px-5 py-3">{{ $p->pesanan?->kode_pesanan ?? '-' }}</td>
                <td class="px-5 py-3">{{ $p->detail_count }}</td>
                <td class="px-5 py-3 font-semibold">Rp {{ number_format($p->total_harga, 0, ',', '.') }}</td>
                <td class="px-5 py-3">{{ $p->admin->nama_pengguna }}</td>
                <td class="px-5 py-3 text-right"><a href="{{ route('admin.penjualan.show', $p) }}" class="font-semibold text-teal-700 hover:underline">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada penjualan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $penjualan->links() }}</div>
@endsection
