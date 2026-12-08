{{-- Bagian rating & ulasan di halaman detail pesanan pelanggan --}}
@if ($pesanan->jenis_pesanan === 'daring' && $pesanan->status_pesanan === \App\Models\Pesanan::STATUS_SELESAI)
@php $u = $pesanan->ulasan; @endphp
<div class="mt-6 rounded-2xl bg-white p-6 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-bold">Rating &amp; Ulasan</h2>
            <p class="mt-1 text-xs text-slate-500">Satu pesanan hanya bisa diberi satu ulasan.</p>
        </div>
        @unless ($u)
            <a href="{{ route('pelanggan.ulasan.create', $pesanan) }}"
                class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">Beri Rating</a>
        @endunless
    </div>

    @if ($u)
    <div class="mt-4 rounded-xl bg-slate-50 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            @include('partials.bintang', ['nilai' => $u->rating, 'ukuran' => 'h-5 w-5'])
            <p class="text-xs text-slate-500">Dikirim {{ $u->dibuat_pada->translatedFormat('d M Y, H:i') }}</p>
        </div>
        <p class="mt-3 whitespace-pre-line break-words text-sm text-slate-700">{{ $u->teks }}</p>

        @if ($u->foto_url)
        <a href="{{ $u->foto_url }}" target="_blank" rel="noopener" class="mt-3 inline-block">
            <img src="{{ $u->foto_url }}" alt="Foto ulasan" class="h-40 w-auto max-w-full rounded-xl object-cover">
        </a>
        @endif

        @if ($u->sudahDibalas())
        <div class="mt-4 rounded-xl border-l-4 border-teal-600 bg-teal-50 px-4 py-3">
            <p class="text-xs font-semibold text-teal-800">Balasan admin &middot; {{ $u->dibalas_pada->translatedFormat('d M Y, H:i') }}</p>
            <p class="mt-1 whitespace-pre-line break-words text-sm text-slate-700">{{ $u->balasan }}</p>
        </div>
        @else
        <p class="mt-4 text-xs text-slate-400">Belum ada balasan dari admin.</p>
        @endif
    </div>
    @else
    <p class="mt-3 text-sm text-slate-500">Pesanan sudah selesai. Bagikan pengalaman bermain Anda lewat rating dan ulasan.</p>
    @endif
</div>
@endif
