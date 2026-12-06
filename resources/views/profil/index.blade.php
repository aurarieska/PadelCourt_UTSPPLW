@extends($awalan === 'admin' ? 'layouts.admin' : 'layouts.pelanggan')

@section('title', 'Profil')

@php
    $inisial = collect(preg_split('/\s+/', trim($pengguna->nama_pengguna)))
        ->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
    $kelasInput = 'mt-2 w-full rounded-xl border bg-slate-50 px-4 py-3 text-sm';
@endphp

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-extrabold">Profil Saya</h1>
    <p class="mt-1 text-sm text-slate-500">Lihat dan perbarui identitas akun serta password Anda.</p>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    {{-- Identitas --}}
    <div class="rounded-2xl bg-white p-6 shadow-sm">
        <div class="flex flex-col items-center text-center">
            <div class="flex h-20 w-20 items-center justify-center rounded-full bg-teal-700 text-2xl font-extrabold text-white">{{ $inisial }}</div>
            <p class="mt-4 text-lg font-extrabold">{{ $pengguna->nama_pengguna }}</p>
            <span class="mt-1 rounded-full bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-700">{{ ucfirst($pengguna->role ?? '-') }}</span>
        </div>
        <dl class="mt-6 space-y-3 rounded-xl bg-slate-50 p-4 text-sm">
            <div>
                <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Email</dt>
                <dd class="mt-1 break-all font-semibold">{{ $pengguna->email }}</dd>
            </div>
            <div>
                <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">No. Telepon</dt>
                <dd class="mt-1 font-semibold">{{ $pengguna->no_telepon }}</dd>
            </div>
        </dl>
    </div>

    <div class="space-y-6 lg:col-span-2">
        {{-- Ubah identitas --}}
        <form method="POST" action="{{ route($awalan . '.profil.identitas') }}" class="rounded-2xl bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')
            <h2 class="font-bold">Ubah Identitas</h2>
            <p class="mt-1 text-xs text-slate-500">Perubahan tidak mengubah nama dan no. HP pada pesanan yang sudah dibuat.</p>

            <label for="nama_pengguna" class="mt-5 block text-sm font-semibold">Nama Lengkap <span class="text-red-500">*</span></label>
            <input id="nama_pengguna" name="nama_pengguna" type="text" maxlength="150" required
                value="{{ old('nama_pengguna', $pengguna->nama_pengguna) }}"
                class="{{ $kelasInput }} {{ $errors->identitas->has('nama_pengguna') ? 'border-red-500' : 'border-slate-200' }}">
            @error('nama_pengguna', 'identitas') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="email" class="block text-sm font-semibold">Email <span class="text-red-500">*</span></label>
                    <input id="email" name="email" type="email" maxlength="100" required
                        value="{{ old('email', $pengguna->email) }}"
                        class="{{ $kelasInput }} {{ $errors->identitas->has('email') ? 'border-red-500' : 'border-slate-200' }}">
                    @error('email', 'identitas') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="no_telepon" class="block text-sm font-semibold">No. Telepon <span class="text-red-500">*</span></label>
                    <input id="no_telepon" name="no_telepon" type="tel" maxlength="15" required inputmode="tel"
                        value="{{ old('no_telepon', $pengguna->no_telepon) }}" placeholder="08xxxxxxxxxx"
                        class="{{ $kelasInput }} {{ $errors->identitas->has('no_telepon') ? 'border-red-500' : 'border-slate-200' }}">
                    @error('no_telepon', 'identitas') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <button type="submit" class="rounded-xl bg-teal-700 px-6 py-3 text-sm font-semibold text-white hover:bg-teal-800">Simpan Identitas</button>
            </div>
        </form>

        {{-- Ganti password --}}
        <form method="POST" action="{{ route($awalan . '.profil.password') }}" class="rounded-2xl bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')
            <h2 class="font-bold">Ganti Password</h2>
            <p class="mt-1 text-xs text-slate-500">Minimal 8 karakter, sama seperti saat mendaftar.</p>

            <label for="password_lama" class="mt-5 block text-sm font-semibold">Password Saat Ini <span class="text-red-500">*</span></label>
            <input id="password_lama" name="password_lama" type="password" required autocomplete="current-password"
                class="{{ $kelasInput }} {{ $errors->password->has('password_lama') ? 'border-red-500' : 'border-slate-200' }}">
            @error('password_lama', 'password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="block text-sm font-semibold">Password Baru <span class="text-red-500">*</span></label>
                    <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                        class="{{ $kelasInput }} {{ $errors->password->has('password') ? 'border-red-500' : 'border-slate-200' }}">
                    @error('password', 'password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold">Konfirmasi Password Baru <span class="text-red-500">*</span></label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"
                        class="{{ $kelasInput }} border-slate-200">
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <button type="submit" class="rounded-xl bg-teal-700 px-6 py-3 text-sm font-semibold text-white hover:bg-teal-800">Ganti Password</button>
            </div>
        </form>
    </div>
</div>
@endsection
