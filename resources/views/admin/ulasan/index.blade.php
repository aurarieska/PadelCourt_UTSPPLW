@extends('layouts.admin')

@section('title', 'Rating & Ulasan')

@section('content')
@php
$tabs = [
    'semua' => 'Semua',
    'belum-dibalas' => 'Belum Dibalas (' . $jumlahBelumDibalas . ')',
    'sudah-dibalas' => 'Sudah Dibalas',
];
@endphp

<h1 class="text-3xl font-extrabold text-slate-900">Rating &amp; Ulasan</h1>
<p class="mt-1 text-sm text-slate-500">Ulasan pelanggan untuk pesanan yang sudah selesai</p>

<div class="mt-6 flex flex-wrap items-center justify-between gap-4">
    {{-- Tab filter status balasan --}}
    <div class="inline-flex rounded-xl bg-slate-200/70 p-1">
        @foreach ($tabs as $kunci => $label)
        <a href="{{ route('admin.ulasan.index', array_filter(['status' => $kunci, 'bintang' => $bintang])) }}"
            class="rounded-lg px-4 py-2 text-sm font-semibold {{ $tab === $kunci ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
            {{ $label }}
        </a>
        @endforeach
    </div>

    {{-- Filter bintang --}}
    <form method="GET" action="{{ route('admin.ulasan.index') }}" class="flex items-center gap-2">
        <input type="hidden" name="status" value="{{ $tab }}">
        <div class="flex items-center gap-2 rounded-xl bg-white px-4 py-2 shadow-sm">
            <i data-lucide="star" class="h-4 w-4 text-amber-500"></i>
            <select name="bintang" onchange="this.form.submit()" class="bg-transparent text-sm font-semibold outline-none">
                <option value="">Semua bintang</option>
                @for ($i = 5; $i >= 1; $i--)
                <option value="{{ $i }}" @selected($bintang === $i)>{{ $i }} bintang</option>
                @endfor
            </select>
        </div>
        @if ($bintang)
        <a href="{{ route('admin.ulasan.index', ['status' => $tab]) }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Reset</a>
        @endif
    </form>
</div>

<div class="mt-4 overflow-x-auto rounded-2xl bg-white shadow-sm">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-100/70">
            <tr class="text-xs font-semibold text-slate-500">
                <th class="px-4 py-4">No</th>
                <th class="px-4 py-4">Kode Pesanan</th>
                <th class="px-4 py-4">Pelanggan</th>
                <th class="px-4 py-4">Lapangan</th>
                <th class="px-4 py-4">Bintang</th>
                <th class="px-4 py-4">Ulasan</th>
                <th class="px-4 py-4 text-center">Foto</th>
                <th class="px-4 py-4">Tanggal</th>
                <th class="px-4 py-4">Status Balasan</th>
                <th class="px-4 py-4 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($ulasan as $u)
            <tr>
                <td class="px-4 py-4 text-slate-500">{{ $ulasan->firstItem() + $loop->index }}</td>
                <td class="px-4 py-4">
                    <a href="{{ route('admin.pesanan.show', $u->id_pesanan) }}" class="font-bold text-teal-800 hover:underline">{{ $u->pesanan->kode_pesanan ?? '-' }}</a>
                </td>
                <td class="px-4 py-4 font-semibold">{{ $u->pengguna->nama_pengguna ?? '-' }}</td>
                <td class="px-4 py-4 text-slate-600">{{ $u->namaLapangan() }}</td>
                <td class="whitespace-nowrap px-4 py-4">@include('partials.bintang', ['nilai' => $u->rating])</td>
                <td class="px-4 py-4 text-slate-600" title="{{ $u->teks }}">{{ \Illuminate\Support\Str::limit($u->teks, 30) }}</td>
                <td class="px-4 py-4 text-center">
                    @if ($u->foto)
                    <span class="inline-flex items-center gap-1 rounded-full bg-sky-100 px-2 py-1 text-xs font-semibold text-sky-700" title="Ada foto">
                        <i data-lucide="image" class="h-3.5 w-3.5"></i> Ada
                    </span>
                    @else
                    <span class="text-xs text-slate-400">-</span>
                    @endif
                </td>
                <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ $u->dibuat_pada->translatedFormat('d M Y') }}</td>
                <td class="whitespace-nowrap px-4 py-4">
                    @if ($u->sudahDibalas())
                    <span class="inline-block rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">Sudah dibalas</span>
                    @else
                    <span class="inline-block rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">Belum dibalas</span>
                    @endif
                </td>
                <td class="px-4 py-4 text-right">
                    <a href="{{ route('admin.ulasan.show', $u) }}"
                        class="rounded-lg bg-slate-100 px-4 py-2 text-xs font-semibold hover:bg-slate-200">Detail</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="10" class="px-6 py-12 text-center text-slate-400">Belum ada ulasan yang cocok dengan filter.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $ulasan->links() }}</div>
@endsection
