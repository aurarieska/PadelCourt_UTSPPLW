@extends('layouts.pelanggan')

@section('title', 'Beri Rating ' . $pesanan->kode_pesanan)

{{-- Pesan galat ditampilkan per isian di form ini, bukan di atas halaman --}}
@section('tanpa-galat', '1')

@section('content')
@php
    $ratingLama = (int) old('rating', 0);
    $namaLapangan = $pesanan->detail->map(fn ($d) => $d->lapangan?->nama_lapangan)->filter()->unique()->implode(', ');
    $tanggalMain = $pesanan->detail->pluck('tanggal_main')->unique()->sort()
        ->map(fn ($t) => \Carbon\Carbon::parse($t)->translatedFormat('d M Y'))->implode(', ');
@endphp

<a href="{{ route('pelanggan.pesanan.show', $pesanan) }}" class="text-sm font-semibold text-teal-700 hover:underline">&larr; Kembali ke pesanan</a>

<h1 class="mt-4 text-2xl font-extrabold">Beri Rating &amp; Ulasan</h1>
<p class="mt-1 text-sm text-slate-600">
    Pesanan <strong>{{ $pesanan->kode_pesanan }}</strong> &middot; {{ $namaLapangan ?: '-' }} &middot; main {{ $tanggalMain ?: '-' }}
</p>

<form method="POST" action="{{ route('pelanggan.ulasan.store', $pesanan) }}" enctype="multipart/form-data" class="mt-6 max-w-2xl space-y-4">
    @csrf

    {{-- Bintang 1-5 (radio disembunyikan, yang diklik ikon bintangnya) --}}
    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <p class="text-sm font-semibold">Rating <span class="text-red-600">*</span></p>
        <div id="pilih-bintang" class="mt-3 flex items-center gap-1" role="radiogroup" aria-label="Pilih rating">
            @for ($i = 1; $i <= 5; $i++)
            <label class="cursor-pointer rounded-md p-0.5 focus-within:ring-2 focus-within:ring-teal-600" title="{{ $i }} bintang" data-nilai="{{ $i }}">
                <input type="radio" name="rating" value="{{ $i }}" class="sr-only" @checked($ratingLama === $i) required>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="ikon-bintang h-10 w-10 transition {{ $i <= $ratingLama ? 'fill-amber-400 text-amber-400' : 'fill-slate-200 text-slate-300' }}"
                    stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 2.5l2.94 5.96 6.56.95-4.75 4.63 1.12 6.54L12 17.5l-5.87 3.08 1.12-6.54L2.5 9.41l6.56-.95L12 2.5z"/>
                </svg>
                <span class="sr-only">{{ $i }} bintang</span>
            </label>
            @endfor
            <span id="label-bintang" class="ml-3 text-sm font-semibold text-slate-500">Klik bintang untuk memberi nilai</span>
        </div>
        @error('rating')
        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Teks ulasan --}}
    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <label for="teks" class="text-sm font-semibold">Ulasan <span class="text-red-600">*</span></label>
        <textarea id="teks" name="teks" rows="3" maxlength="100" required
            class="mt-2 w-full rounded-xl border px-4 py-2 text-sm outline-none focus:border-teal-600 {{ $errors->has('teks') ? 'border-red-500' : 'border-slate-200' }}"
            placeholder="Contoh: Lapangan bersih, lampu terang, pelayanan ramah.">{{ old('teks') }}</textarea>
        <div class="mt-1 flex items-center justify-between text-xs">
            <span class="text-slate-500">Maksimal 100 karakter.</span>
            <span id="hitung-teks" class="font-semibold text-slate-500">0/100</span>
        </div>
        @error('teks')
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Foto opsional + pratinjau --}}
    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <p class="text-sm font-semibold">Foto <span class="font-normal text-slate-500">(opsional)</span></p>
        <div class="mt-2 rounded-xl border border-dashed bg-slate-50 p-5 {{ $errors->has('foto') ? 'border-red-500' : 'border-slate-300' }}">
            <div class="flex flex-wrap items-center gap-5">
                <div class="flex h-32 w-44 items-center justify-center overflow-hidden rounded-xl bg-white text-xs text-slate-400">
                    <span id="foto-kosong">Belum ada foto</span>
                    <img id="foto-pratinjau" src="" alt="Pratinjau foto" class="hidden h-full w-full object-cover">
                </div>
                <div>
                    <p id="foto-nama" class="text-sm font-semibold">Tidak ada berkas dipilih</p>
                    <p class="mt-1 text-xs text-slate-500">Format JPG, JPEG, PNG, atau WEBP, maks 2 MB</p>
                    <div class="mt-3 flex items-center gap-3">
                        <label for="foto"
                            class="inline-flex cursor-pointer items-center rounded-lg bg-white px-4 py-2 text-xs font-semibold text-teal-700 shadow-sm hover:bg-slate-100">
                            Pilih foto
                        </label>
                        <button type="button" id="foto-hapus" class="hidden text-xs font-semibold text-red-600 hover:underline">Hapus foto</button>
                    </div>
                    <input id="foto" type="file" name="foto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="hidden">
                </div>
            </div>
        </div>
        <p id="foto-galat" class="mt-1 hidden text-xs text-red-600"></p>
        @error('foto')
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <button class="rounded-xl bg-teal-700 px-6 py-3 text-sm font-semibold text-white hover:bg-teal-800">Kirim Ulasan</button>
</form>
@endsection

@push('scripts')
<script>
(function () {
    // ---------- Bintang ----------
    const label = ['', 'Sangat buruk', 'Buruk', 'Cukup', 'Bagus', 'Sangat bagus'];
    const wadah = document.getElementById('pilih-bintang');
    const tulisan = document.getElementById('label-bintang');
    const pilihan = Array.from(wadah.querySelectorAll('label[data-nilai]'));

    function nilaiTerpilih() {
        const r = wadah.querySelector('input[name="rating"]:checked');
        return r ? Number(r.value) : 0;
    }

    function warnai(n) {
        pilihan.forEach(function (l) {
            const ikon = l.querySelector('.ikon-bintang');
            const nyala = Number(l.dataset.nilai) <= n;
            ikon.classList.toggle('fill-amber-400', nyala);
            ikon.classList.toggle('text-amber-400', nyala);
            ikon.classList.toggle('fill-slate-200', ! nyala);
            ikon.classList.toggle('text-slate-300', ! nyala);
        });
        tulisan.textContent = n ? n + ' bintang - ' + label[n] : 'Klik bintang untuk memberi nilai';
    }

    pilihan.forEach(function (l) {
        l.addEventListener('mouseenter', function () { warnai(Number(l.dataset.nilai)); });
        l.querySelector('input').addEventListener('change', function () { warnai(nilaiTerpilih()); });
    });
    wadah.addEventListener('mouseleave', function () { warnai(nilaiTerpilih()); });
    warnai(nilaiTerpilih());

    // ---------- Penghitung karakter ----------
    const teks = document.getElementById('teks');
    const hitung = document.getElementById('hitung-teks');
    const maks = Number(teks.getAttribute('maxlength'));

    function perbaruiHitungan() {
        const n = teks.value.length;
        hitung.textContent = n + '/' + maks;
        hitung.classList.toggle('text-red-600', n >= maks);
        hitung.classList.toggle('text-slate-500', n < maks);
    }
    teks.addEventListener('input', perbaruiHitungan);
    perbaruiHitungan();

    // ---------- Foto: cek tipe/ukuran di browser + pratinjau (validasi utama tetap di server) ----------
    const input = document.getElementById('foto');
    const img = document.getElementById('foto-pratinjau');
    const kosong = document.getElementById('foto-kosong');
    const nama = document.getElementById('foto-nama');
    const hapus = document.getElementById('foto-hapus');
    const galat = document.getElementById('foto-galat');
    const tipeBoleh = ['image/jpeg', 'image/png', 'image/webp'];
    let urlLama = null;

    function bersihkan(pesan) {
        input.value = '';
        if (urlLama) { URL.revokeObjectURL(urlLama); urlLama = null; }
        img.src = '';
        img.classList.add('hidden');
        kosong.classList.remove('hidden');
        hapus.classList.add('hidden');
        nama.textContent = 'Tidak ada berkas dipilih';
        galat.textContent = pesan || '';
        galat.classList.toggle('hidden', ! pesan);
    }

    input.addEventListener('change', function () {
        const berkas = this.files[0];
        if (! berkas) { bersihkan(); return; }

        if (! tipeBoleh.includes(berkas.type)) {
            bersihkan('Foto harus berformat JPG, JPEG, PNG, atau WEBP.');
            return;
        }
        if (berkas.size > 2 * 1024 * 1024) {
            bersihkan('Ukuran foto maksimal 2 MB.');
            return;
        }

        if (urlLama) URL.revokeObjectURL(urlLama);
        urlLama = URL.createObjectURL(berkas);
        img.src = urlLama;
        img.classList.remove('hidden');
        kosong.classList.add('hidden');
        hapus.classList.remove('hidden');
        nama.textContent = berkas.name;
        galat.classList.add('hidden');
    });

    hapus.addEventListener('click', function () { bersihkan(); });
})();
</script>
@endpush
