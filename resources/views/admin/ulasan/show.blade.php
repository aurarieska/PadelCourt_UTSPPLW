@extends('layouts.admin')

@section('title', 'Detail Ulasan ' . ($ulasan->pesanan->kode_pesanan ?? ''))

@section('content')
@php
$p = $ulasan->pesanan;
$tanggalMain = $p?->detail->sortBy(fn ($d) => $d->tanggal_main . $d->jam_mulai)
    ->map(fn ($d) => \Carbon\Carbon::parse($d->tanggal_main)->translatedFormat('d M Y') . ' · ' . substr($d->jam_mulai, 0, 5) . ' - ' . \Carbon\Carbon::parse($d->jam_mulai)->addHour()->format('H:i'))
    ->unique()
    ?? collect();
$isiBalasan = old('balasan', $ulasan->balasan ?? '');
@endphp

<a href="{{ route('admin.ulasan.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-teal-700">
    <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke daftar ulasan
</a>

<div class="mt-4 flex items-center justify-between">
    <h1 class="text-3xl font-extrabold text-slate-900">Detail Ulasan</h1>
    @if ($ulasan->sudahDibalas())
    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">Sudah dibalas</span>
    @else
    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">Belum dibalas</span>
    @endif
</div>

<div class="mt-6 grid grid-cols-2 gap-6">
    {{-- Identitas + isi ulasan --}}
    <div class="space-y-6">
        <div class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="flex items-center gap-2 font-bold"><i data-lucide="clipboard-list" class="h-4 w-4 text-teal-700"></i> Identitas</h2>

            <div class="mt-4 grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-4 text-sm">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Pelanggan</p>
                    <p class="mt-1 font-bold">{{ $ulasan->pengguna->nama_pengguna ?? '-' }}</p>
                    <p class="text-xs text-slate-500">{{ $ulasan->pengguna->email ?? '' }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Kode Pesanan</p>
                    @if ($p)
                    <a href="{{ route('admin.pesanan.show', $p) }}" class="mt-1 inline-block font-bold text-teal-800 hover:underline">{{ $p->kode_pesanan }}</a>
                    @else
                    <p class="mt-1 font-bold">-</p>
                    @endif
                </div>
                <div class="col-span-2">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Lapangan</p>
                    <p class="mt-1 font-bold">{{ $ulasan->namaLapangan() }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Tanggal Main</p>
                    @forelse ($tanggalMain as $t)
                    <p class="mt-1 font-bold">{{ $t }}</p>
                    @empty
                    <p class="mt-1 font-bold">-</p>
                    @endforelse
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Tanggal Ulasan</p>
                    <p class="mt-1 font-bold">{{ $ulasan->dibuat_pada->translatedFormat('d M Y, H:i') }}</p>
                </div>
            </div>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="flex items-center gap-2 font-bold"><i data-lucide="message-square-text" class="h-4 w-4 text-teal-700"></i> Ulasan Pelanggan</h2>
            <div class="mt-4 flex items-center gap-3">
                @include('partials.bintang', ['nilai' => $ulasan->rating, 'ukuran' => 'h-6 w-6'])
                <span class="text-sm font-bold text-slate-700">{{ $ulasan->rating }}/5</span>
            </div>
            <p class="mt-4 whitespace-pre-line break-words rounded-xl bg-slate-50 p-4 text-sm text-slate-700">{{ $ulasan->teks }}</p>
        </div>
    </div>

    {{-- Foto + balasan --}}
    <div class="space-y-6">
        <div class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="flex items-center gap-2 font-bold"><i data-lucide="image" class="h-4 w-4 text-teal-700"></i> Foto</h2>
            @if ($ulasan->foto_url)
            <a href="{{ $ulasan->foto_url }}" target="_blank" rel="noopener" class="mt-4 block">
                <img src="{{ $ulasan->foto_url }}" alt="Foto ulasan" class="max-h-[28rem] w-full rounded-xl bg-slate-50 object-contain">
            </a>
            <p class="mt-2 text-xs text-slate-400">Klik foto untuk membuka ukuran asli.</p>
            @elseif ($ulasan->foto)
            <div class="mt-4 rounded-xl bg-amber-50 px-4 py-6 text-center text-sm text-amber-700">
                Berkas foto tidak ditemukan di storage/app/public/ulasan. Pastikan sudah menjalankan php artisan storage:link.
            </div>
            @else
            <div class="mt-4 rounded-xl bg-slate-50 px-4 py-6 text-center text-sm text-slate-400">Pelanggan tidak menyertakan foto.</div>
            @endif
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="flex items-center gap-2 font-bold"><i data-lucide="reply" class="h-4 w-4 text-teal-700"></i> Balasan Admin</h2>
            @if ($ulasan->sudahDibalas())
            <p class="mt-1 text-xs text-slate-500">Terakhir dibalas {{ $ulasan->dibalas_pada->translatedFormat('d M Y, H:i') }} WIB. Balasan bisa diubah lagi.</p>
            @endif

            <form method="POST" action="{{ route('admin.ulasan.balas', $ulasan) }}" class="mt-4">
                @csrf
                @method('PUT')
                <textarea id="balasan" name="balasan" rows="5" maxlength="500" required
                    placeholder="Tulis balasan untuk pelanggan..."
                    class="w-full rounded-xl border bg-slate-50 px-4 py-3 text-sm outline-none focus:border-teal-600 {{ $errors->has('balasan') ? 'border-red-500' : 'border-slate-200' }}">{{ $isiBalasan }}</textarea>
                <div class="mt-1 flex items-center justify-between text-xs">
                    <span class="text-slate-500">Wajib diisi, maksimal 500 karakter.</span>
                    <span id="hitung-balasan" class="font-semibold text-slate-500">0/500</span>
                </div>
                @error('balasan')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
                <button type="submit" class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 py-3 text-sm font-bold text-white hover:bg-teal-800">
                    <i data-lucide="send" class="h-4 w-4"></i> {{ $ulasan->sudahDibalas() ? 'Perbarui Balasan' : 'Kirim Balasan' }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Penghitung karakter balasan
    const isian = document.getElementById('balasan');
    const hitung = document.getElementById('hitung-balasan');
    const maks = Number(isian.getAttribute('maxlength'));

    function perbarui() {
        const n = isian.value.length;
        hitung.textContent = n + '/' + maks;
        hitung.classList.toggle('text-red-600', n >= maks);
        hitung.classList.toggle('text-slate-500', n < maks);
    }
    isian.addEventListener('input', perbarui);
    perbarui();
})();
</script>
@endpush
