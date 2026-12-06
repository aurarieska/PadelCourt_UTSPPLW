{{-- 'menunggu verifikasi' tidak dipakai lagi; 'terverifikasi' ditampilkan sebagai "Lunas" (keputusan A2) --}}
@php
    [$warna, $label] = match ($status) {
        'menunggu pembayaran' => ['bg-sky-100 text-sky-700', 'Menunggu Pembayaran'],
        'terverifikasi' => ['bg-emerald-100 text-emerald-700', 'Lunas'],
        'selesai' => ['bg-slate-100 text-slate-600', 'Selesai'],
        'batal' => ['bg-red-100 text-red-600', 'Batal'],
        default => ['bg-slate-100 text-slate-600', ucwords($status)],
    };
@endphp
<span class="inline-block rounded-full px-3 py-1 text-xs font-semibold {{ $warna }}">{{ $label }}</span>
