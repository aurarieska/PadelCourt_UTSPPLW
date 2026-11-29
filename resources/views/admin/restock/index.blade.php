@extends('layouts.admin')

@section('title', 'Restock')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <h1 class="text-2xl font-extrabold">Restock Alat</h1>
    <a href="{{ route('admin.restock.create') }}" class="rounded-xl bg-teal-700 px-5 py-3 text-sm font-semibold text-white hover:bg-teal-800">+ Restock Baru</a>
</div>

<div class="overflow-hidden rounded-2xl bg-white shadow-sm">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-100 text-xs uppercase text-slate-500">
            <tr><th class="px-5 py-3">Waktu</th><th class="px-5 py-3">Alat</th><th class="px-5 py-3">Jumlah</th><th class="px-5 py-3">Catatan</th><th class="px-5 py-3">Admin</th></tr>
        </thead>
        <tbody>
        @forelse ($restock as $r)
            <tr class="border-t border-slate-100">
                <td class="px-5 py-3">{{ $r->tanggal_restock->format('d M Y H:i') }}</td>
                <td class="px-5 py-3 font-semibold">{{ $r->alat->nama_alat }}</td>
                <td class="px-5 py-3">+{{ $r->jumlah }}</td>
                <td class="px-5 py-3 text-slate-600">{{ $r->catatan ?? '-' }}</td>
                <td class="px-5 py-3">{{ $r->admin->nama_pengguna }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada restock.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $restock->links() }}</div>
@endsection
