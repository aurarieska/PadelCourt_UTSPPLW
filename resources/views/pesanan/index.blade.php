@extends('layouts.pelanggan')

@section('title', 'Pesanan Saya')

@section('content')
<h1 class="mb-6 text-2xl font-extrabold">Pesanan Saya</h1>

<div class="overflow-hidden rounded-2xl bg-white shadow-sm">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-100 text-xs uppercase text-slate-500">
            <tr><th class="px-5 py-3">Kode</th><th class="px-5 py-3">Tanggal Pesan</th><th class="px-5 py-3">Sesi</th><th class="px-5 py-3">Total</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Ulasan</th><th class="px-5 py-3"></th></tr>
        </thead>
        <tbody>
        @forelse ($pesanan as $p)
            <tr class="border-t border-slate-100 align-top">
                <td class="px-5 py-3 font-semibold">{{ $p->kode_pesanan }}</td>
                <td class="px-5 py-3">{{ $p->tanggal_pesan->format('d M Y H:i') }}</td>
                <td class="px-5 py-3">{{ $p->detail_count }}</td>
                <td class="px-5 py-3">Rp {{ number_format($p->total_harga, 0, ',', '.') }}</td>
                <td class="px-5 py-3">@include('partials.badge-pesanan', ['status' => $p->status_pesanan])</td>
                <td class="max-w-xs px-5 py-3">
                    @if ($p->ulasan)
                        @include('partials.bintang', ['nilai' => $p->ulasan->rating])
                        <p class="mt-1 break-words text-xs text-slate-600">{{ $p->ulasan->teks }}</p>
                        @if ($p->ulasan->foto_url)
                            <a href="{{ $p->ulasan->foto_url }}" target="_blank" rel="noopener" class="mt-2 inline-block">
                                <img src="{{ $p->ulasan->foto_url }}" alt="Foto ulasan" class="h-12 w-16 rounded-lg object-cover">
                            </a>
                        @endif
                        @if ($p->ulasan->sudahDibalas())
                            <p class="mt-2 break-words rounded-lg bg-teal-50 px-2 py-1 text-xs text-teal-800">
                                <span class="font-semibold">Balasan admin:</span> {{ \Illuminate\Support\Str::limit($p->ulasan->balasan, 60) }}
                            </p>
                        @endif
                    @elseif ($p->bisaDiulas())
                        <a href="{{ route('pelanggan.ulasan.create', $p) }}"
                            class="inline-block rounded-lg bg-teal-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-800">Beri Rating</a>
                    @else
                        <span class="text-xs text-slate-400">-</span>
                    @endif
                </td>
                <td class="px-5 py-3 text-right"><a href="{{ route('pelanggan.pesanan.show', $p) }}" class="font-semibold text-teal-700 hover:underline">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-5 py-8 text-center text-slate-500">Belum ada pesanan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $pesanan->links() }}</div>
@endsection
