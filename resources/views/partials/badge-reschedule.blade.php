{{-- badge status permintaan reschedule --}}
@php
    [$warna, $label] = match ($status) {
        'menunggu' => ['bg-amber-100 text-amber-700', 'Menunggu'],
        'disetujui' => ['bg-emerald-100 text-emerald-700', 'Disetujui'],
        'ditolak' => ['bg-red-100 text-red-600', 'Ditolak'],
        default => ['bg-slate-100 text-slate-600', ucfirst($status)],
    };
@endphp
<span class="inline-block rounded-full px-3 py-1 text-xs font-semibold {{ $warna }}">{{ $label }}</span>
