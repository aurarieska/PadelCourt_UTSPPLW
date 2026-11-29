@extends('layouts.admin')

@section('title', 'Detail Penjualan')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <h1 class="text-2xl font-extrabold">Penjualan #{{ $penjualan->id_penjualan }}</h1>
    <a href="{{ route('admin.penjualan.index') }}" class="text-sm font-semibold text-teal-700 hover:underline">&larr; Kembali</a>
</div>

<div class="max-w-2xl rounded-2xl bg-white p-8 shadow-sm">
    <p class="text-sm text-slate-500">
        {{ $penjualan->tanggal_jual->format('d M Y H:i') }} &middot; Admin: {{ $penjualan->admin->nama_pengguna }}
        @if ($penjualan->pesanan) &middot; Pesanan: {{ $penjualan->pesanan->kode_pesanan }} @endif
    </p>

    <table class="mt-5 w-full text-left text-sm">
        <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Alat</th><th>Jumlah</th><th>Harga</th><th class="text-right">Subtotal</th></tr></thead>
        <tbody>
        @foreach ($penjualan->detail as $d)
            <tr class="border-t border-slate-100">
                <td class="py-2 font-semibold">{{ $d->alat->nama_alat }}</td>
                <td>{{ $d->jumlah }}</td>
                <td>Rp {{ number_format($d->harga_satuan, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($d->jumlah * $d->harga_satuan, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="mt-4 text-right text-lg font-extrabold">Total: Rp {{ number_format($penjualan->total_harga, 0, ',', '.') }}</p>
</div>
@endsection
