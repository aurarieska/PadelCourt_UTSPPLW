@extends('layouts.pelanggan')

@section('title', 'Pesanan ' . $pesanan->kode_pesanan)

@section('content')
<a href="{{ route('pelanggan.pesanan.index') }}" class="text-sm font-semibold text-teal-700 hover:underline">&larr; Pesanan saya</a>

<div class="mt-4 rounded-2xl bg-white p-6 shadow-sm">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-extrabold">{{ $pesanan->kode_pesanan }}</h1>
        @include('partials.badge-pesanan', ['status' => $pesanan->status_pesanan])
    </div>

    <table class="mt-5 w-full text-left text-sm">
        <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Lapangan</th><th>Tanggal</th><th>Sesi</th><th class="text-right">Harga</th></tr></thead>
        <tbody>
        {{-- diurutkan per tanggal & jam karena jadwal bisa berubah setelah reschedule --}}
        @foreach ($pesanan->detail->sortBy(fn ($d) => $d->tanggal_main . $d->jam_mulai) as $d)
            <tr class="border-t border-slate-100">
                <td class="py-2 font-semibold">{{ $d->lapangan->nama_lapangan }}</td>
                <td>{{ $d->tanggal_main }}</td>
                <td>{{ substr($d->jam_mulai, 0, 5) }} - {{ sprintf('%02d:00', (int) $d->jam_mulai + 1) }}</td>
                <td class="text-right">Rp {{ number_format($d->harga_satuan, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="mt-4 text-right text-lg font-extrabold">Total: Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</p>
</div>

@include('pesanan._pembayaran')


@include('pesanan._reschedule')

@include('pesanan._ulasan')
@endsection
