<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Profil pengguna (pelanggan dan admin).
 * - Identitas: nama, email, no. telepon (aturan sama dengan RegistrasiController).
 * - Password: wajib memasukkan password saat ini.
 * Data pemesan pada pesanan lama tidak ikut berubah (nama/no. HP disimpan per pesanan).
 */
class ProfilController extends Controller
{
    public function index(): View
    {
        $pengguna = Auth::user()->load('peran');
        $awalan = $pengguna->isAdmin() ? 'admin' : 'pelanggan';

        return view('profil.index', compact('pengguna', 'awalan'));
    }

    public function updateIdentitas(Request $request): RedirectResponse
    {
        $pengguna = Auth::user();

        $data = $request->validateWithBag('identitas', [
            'nama_pengguna' => 'required|string|min:3|max:150',
            'email' => ['required', 'email', 'max:100', Rule::unique('pengguna', 'email')->ignore($pengguna->id_pengguna, 'id_pengguna')],
            'no_telepon' => ['required', 'regex:/^[0-9+]{8,15}$/'],
        ], [
            'nama_pengguna.required' => 'Nama wajib diisi.',
            'nama_pengguna.min' => 'Nama minimal 3 karakter.',
            'nama_pengguna.max' => 'Nama maksimal 150 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'no_telepon.required' => 'No. telepon wajib diisi.',
            'no_telepon.regex' => 'No. telepon hanya angka (8-15 digit).',
        ]);

        $pengguna->fill($data);

        if (! $pengguna->isDirty()) {
            return back()->with('sukses', 'Tidak ada perubahan pada profil.');
        }

        DB::transaction(fn () => $pengguna->save());

        return back()->with('sukses', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validateWithBag('password', [
            'password_lama' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed|different:password_lama',
        ], [
            'password_lama.required' => 'Password saat ini wajib diisi.',
            'password_lama.current_password' => 'Password saat ini salah.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        $pengguna = Auth::user();
        DB::transaction(fn () => $pengguna->update(['password' => $request->input('password')])); // di-hash otomatis oleh cast model

        $request->session()->regenerate();

        return back()->with('sukses', 'Password berhasil diganti.');
    }
}
