@extends('layouts.admin')

@section('title', 'Kelola Reschedule')

{{-- Daftar permintaan reschedule + tombol Setujui / Tolak --}}
@section('content')
@php
$tabs = [
    'menunggu' => 'Menunggu (' . $jumlahMenunggu . ')',
    'disetujui' => 'Disetujui',
    'ditolak' => 'Ditolak',
    'semua' => 'Semua',
];
@endphp

<h1 class="text-3xl font-extrabold text-slate-900">Kelola Reschedule</h1>
<p class="mt-1 text-sm text-slate-500">Permintaan pindah jadwal dari pelanggan. Ketersediaan dicek ulang saat disetujui.</p>

<div class="mt-6 inline-flex rounded-xl bg-slate-200/70 p-1">
    @foreach ($tabs as $kunci => $label)
    <a href="{{ route('admin.reschedule.index', ['status' => $kunci]) }}"
        class="rounded-lg px-4 py-2 text-sm font-semibold {{ $tab === $kunci ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
        {{ $label }}
    </a>
    @endforeach
</div>

@if ($errors->any())
<div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
    @foreach ($errors->all() as $e) <p>{{ $e }}</p> @endforeach
</div>
@endif

<div class="mt-4 overflow-hidden rounded-2xl bg-white shadow-sm">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-100/70">
            <tr class="text-xs font-semibold text-slate-500">
                <th class="px-5 py-4">Pesanan / Pelanggan</th>
                <th class="px-5 py-4">Perubahan Jadwal</th>
                <th class="px-5 py-4">Alasan</th>
                <th class="px-5 py-4">Status</th>
                <th class="px-5 py-4 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($permintaan as $r)
            <tr class="align-top">
                <td class="px-5 py-4">
                    <a href="{{ route('admin.pesanan.show', $r->id_pesanan) }}" class="font-bold text-teal-800 hover:underline">{{ $r->pesanan->kode_pesanan }}</a>
                    <p class="font-semibold">{{ $r->pengguna->nama_pengguna }}</p>
                    <p class="text-xs text-slate-500">{{ $r->pengguna->email }} &middot; {{ $r->pengguna->no_telepon }}</p>
                    <p class="mt-1 text-xs text-slate-400">Diajukan {{ $r->tanggal_pengajuan->translatedFormat('d M Y, H:i') }}</p>
                </td>
                <td class="px-5 py-4">
                    @foreach ($r->detail as $rd)
                    <div class="mb-2">
                        <p class="text-xs font-semibold text-slate-700">{{ $rd->lapangan->nama_lapangan }}</p>
                        <p class="text-xs text-slate-500 line-through">{{ $rd->labelLama() }}</p>
                        <p class="text-xs font-semibold text-teal-800">&rarr; {{ $rd->labelBaru() }}</p>
                    </div>
                    @endforeach
                </td>
                <td class="max-w-xs px-5 py-4 text-xs text-slate-600">
                    {{ $r->alasan }}
                    @if ($r->alasan_tolak)
                    <p class="mt-2 font-semibold text-red-600">Ditolak: {{ $r->alasan_tolak }}</p>
                    @endif
                </td>
                <td class="px-5 py-4">
                    @include('partials.badge-reschedule', ['status' => $r->status])
                    @if ($r->admin)
                    <p class="mt-1 text-xs text-slate-400">oleh {{ $r->admin->nama_pengguna }}<br>{{ $r->tanggal_diproses?->translatedFormat('d M Y, H:i') }}</p>
                    @endif
                </td>
                <td class="px-5 py-4 text-right">
                    @if ($r->status === 'menunggu')
                    <div class="flex flex-col items-end gap-2">
                        <form method="POST" action="{{ route('admin.reschedule.setujui', $r) }}"
                            onsubmit="return confirm('Setujui reschedule pesanan {{ $r->pesanan->kode_pesanan }}?')">
                            @csrf
                            @method('PATCH')
                            <button class="rounded-lg bg-teal-700 px-4 py-2 text-xs font-semibold text-white hover:bg-teal-800">Setujui</button>
                        </form>
                        <details class="w-56 text-left">
                            <summary class="cursor-pointer rounded-lg bg-red-50 px-4 py-2 text-center text-xs font-semibold text-red-600 hover:bg-red-100">Tolak</summary>
                            <form method="POST" action="{{ route('admin.reschedule.tolak', $r) }}" class="mt-2 space-y-2">
                                @csrf
                                @method('PATCH')
                                <textarea name="alasan_tolak" rows="3" maxlength="500" required
                                    class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs"
                                    placeholder="Alasan penolakan (wajib)"></textarea>
                                <button class="w-full rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white hover:bg-red-700">Kirim Penolakan</button>
                            </form>
                        </details>
                    </div>
                    @else
                    <span class="text-xs text-slate-400">Sudah diproses</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="px-6 py-12 text-center text-slate-400">Tidak ada permintaan reschedule.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $permintaan->links() }}</div>
@endsection
