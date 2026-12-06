{{-- Bagian pembayaran di halaman detail pesanan pelanggan (Midtrans Snap, Sandbox) --}}
@if ($pesanan->status_pesanan === 'menunggu pembayaran')
<div class="mt-6 rounded-2xl bg-white p-6 shadow-sm">
    <h2 class="font-bold">Pembayaran</h2>
    <p class="mt-1 text-sm text-slate-600">
        Bayar sebesar <strong>Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</strong> sebelum
        <strong>{{ $pesanan->batas_bayar?->translatedFormat('d M Y H:i') }} WIB</strong>
        (sisa <span id="sisa-waktu" data-batas="{{ $pesanan->batas_bayar?->toIso8601String() }}">-</span>).
        Pilih metode pembayaran (QRIS, e-wallet, virtual account, kartu) di jendela Midtrans.
    </p>

    <div class="mt-4 flex flex-wrap items-center gap-4">
        <button id="tombol-bayar" type="button"
            class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 disabled:cursor-not-allowed disabled:opacity-50">
            Bayar sekarang
        </button>
        <a href="{{ route('pelanggan.pesanan.cek', $pesanan) }}" class="text-sm font-semibold text-teal-700 hover:underline">Cek status pembayaran</a>
    </div>
    <p id="pesan-bayar" class="mt-3 hidden text-sm text-red-600"></p>

    <form method="POST" action="{{ route('pelanggan.pesanan.batal', $pesanan) }}" class="mt-4" onsubmit="return confirm('Batalkan pesanan ini?')">
        @csrf
        @method('PATCH')
        <button class="text-sm font-semibold text-red-600 hover:underline">Batalkan pesanan</button>
    </form>
</div>

@push('scripts')
<script src="{{ config('midtrans.snap_js_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
(function () {
    const tombol = document.getElementById('tombol-bayar');
    const pesan = document.getElementById('pesan-bayar');
    const urlCek = @json(route('pelanggan.pesanan.cek', $pesanan));
    const urlBayar = @json(route('pelanggan.pesanan.bayar', $pesanan));

    // Hitung mundur batas bayar
    const sisa = document.getElementById('sisa-waktu');
    const batas = new Date(sisa.dataset.batas);
    function hitung() {
        const detik = Math.max(0, Math.floor((batas - new Date()) / 1000));
        sisa.textContent = Math.floor(detik / 60) + ' menit ' + String(detik % 60).padStart(2, '0') + ' detik';
        if (detik === 0) { tombol.disabled = true; }
    }
    hitung();
    setInterval(hitung, 1000);

    function tampilkan(teks) {
        pesan.textContent = teks;
        pesan.classList.remove('hidden');
    }

    tombol.addEventListener('click', async function () {
        tombol.disabled = true;
        pesan.classList.add('hidden');
        try {
            const res = await fetch(urlBayar, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (!res.ok) {
                tampilkan(data.pesan || 'Gagal memulai pembayaran.');
                tombol.disabled = false;
                return;
            }
            if (!window.snap) {
                tampilkan('Snap.js gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.');
                tombol.disabled = false;
                return;
            }
            // Hasil di browser hanya pemicu; status asli selalu dicek ke server (Status API)
            window.snap.pay(data.token, {
                onSuccess: () => { location.href = urlCek; },
                onPending: () => { location.href = urlCek; },
                onError: () => { location.href = urlCek; },
                onClose: () => { tombol.disabled = false; },
            });
        } catch (e) {
            tampilkan('Terjadi kesalahan jaringan. Coba lagi.');
            tombol.disabled = false;
        }
    });
})();
</script>
@endpush
@elseif ($pesanan->status_pesanan === 'batal')
<div class="mt-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-600">
    Pesanan dibatalkan ({{ $pesanan->alasan_batal }}).
    @if ($pesanan->catatan_batal) Keterangan: {{ $pesanan->catatan_batal }} @endif
</div>
@elseif (in_array($pesanan->status_pesanan, ['terverifikasi', 'selesai'], true))
<div class="mt-6 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
    @if ($pesanan->status_pesanan === 'terverifikasi')
        Pembayaran lunas. Sampai jumpa di lapangan!
    @else
        Pesanan selesai. Terima kasih sudah bermain!
    @endif
    @if ($pesanan->transaksi)
        <span class="block text-xs text-emerald-600">
            Dibayar {{ $pesanan->transaksi->tanggal_bayar->translatedFormat('d M Y H:i') }} lewat {{ $pesanan->transaksi->labelMetode() }}.
        </span>
    @endif
</div>
@endif
