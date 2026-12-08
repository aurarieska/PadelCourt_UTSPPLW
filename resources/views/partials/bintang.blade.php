{{-- Tampilan bintang rating (hanya baca). Parameter: $nilai (1-5), $ukuran (kelas Tailwind, opsional) --}}
@php
    $nilai = (int) ($nilai ?? 0);
    $ukuran = $ukuran ?? 'h-4 w-4';
@endphp
<span class="inline-flex items-center gap-0.5" title="{{ $nilai }} dari 5 bintang" aria-label="{{ $nilai }} dari 5 bintang">
    @for ($i = 1; $i <= 5; $i++)
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="{{ $ukuran }} {{ $i <= $nilai ? 'fill-amber-400 text-amber-400' : 'fill-slate-200 text-slate-200' }}" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 2.5l2.94 5.96 6.56.95-4.75 4.63 1.12 6.54L12 17.5l-5.87 3.08 1.12-6.54L2.5 9.41l6.56-.95L12 2.5z"/>
        </svg>
    @endfor
</span>
