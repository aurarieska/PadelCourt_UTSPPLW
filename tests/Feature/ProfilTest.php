<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

// Menu Profil: lihat identitas, ganti nama/email/no. telepon, ganti password (pelanggan & admin)
class ProfilTest extends PadelTestCase
{
    public function test_pelanggan_dan_admin_dapat_membuka_profil_dan_menu_tampil(): void
    {
        $pelanggan = $this->buatPengguna();
        $this->actingAs($pelanggan)->get(route('pelanggan.profil.index'))->assertOk()
            ->assertSee('Profil Saya')->assertSee($pelanggan->email)->assertSee($pelanggan->no_telepon)->assertSee('Pelanggan');
        $this->actingAs($pelanggan)->get(route('katalog.index'))
            ->assertSee('href="' . route('pelanggan.profil.index') . '"', false)->assertSee('Dashboard');

        $admin = $this->buatPengguna('admin');
        $this->actingAs($admin)->get(route('admin.profil.index'))->assertOk()->assertSee($admin->email)->assertSee('Admin');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('href="' . route('admin.profil.index') . '"', false);
    }

    public function test_ubah_nama_email_dan_no_telepon(): void
    {
        $pelanggan = $this->buatPengguna();

        $this->actingAs($pelanggan)->from(route('pelanggan.profil.index'))->put(route('pelanggan.profil.identitas'), [
            'nama_pengguna' => 'Nama Baru Sekali',
            'email' => 'email.baru@test.com',
            'no_telepon' => '+6281299998888',
        ])->assertRedirect(route('pelanggan.profil.index'))->assertSessionHas('sukses', 'Profil berhasil diperbarui.');

        $pelanggan->refresh();
        $this->assertSame('Nama Baru Sekali', $pelanggan->nama_pengguna);
        $this->assertSame('email.baru@test.com', $pelanggan->email);
        $this->assertSame('+6281299998888', $pelanggan->no_telepon);
    }

    public function test_validasi_identitas_sama_dengan_registrasi(): void
    {
        $pelanggan = $this->buatPengguna();
        $lain = $this->buatPengguna();

        $this->actingAs($pelanggan)->put(route('pelanggan.profil.identitas'), [
            'nama_pengguna' => 'AB',              // min 3
            'email' => $lain->email,              // sudah dipakai orang lain
            'no_telepon' => '0812-abc',           // hanya angka/+, 8-15
        ])->assertSessionHasErrorsIn('identitas', ['nama_pengguna', 'email', 'no_telepon']);

        // Email milik sendiri boleh tetap sama
        $this->actingAs($pelanggan)->put(route('pelanggan.profil.identitas'), [
            'nama_pengguna' => 'Nama Tetap',
            'email' => $pelanggan->email,
            'no_telepon' => $pelanggan->no_telepon,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nama Tetap', $pelanggan->fresh()->nama_pengguna);
    }

    public function test_ganti_password_dan_login_dengan_password_baru(): void
    {
        $pelanggan = $this->buatPengguna(); // password awal: password123

        $this->actingAs($pelanggan)->put(route('pelanggan.profil.password'), [
            'password_lama' => 'password123',
            'password' => 'PasswordBaru#1',
            'password_confirmation' => 'PasswordBaru#1',
        ])->assertSessionHas('sukses', 'Password berhasil diganti.');

        $this->assertTrue(Hash::check('PasswordBaru#1', $pelanggan->fresh()->password));
        $this->assertTrue(Auth::validate(['email' => $pelanggan->email, 'password' => 'PasswordBaru#1']));
        $this->assertFalse(Auth::validate(['email' => $pelanggan->email, 'password' => 'password123']));
    }

    public function test_validasi_ganti_password(): void
    {
        $admin = $this->buatPengguna('admin');

        $this->actingAs($admin)->put(route('admin.profil.password'), [
            'password_lama' => 'salah-sekali',
            'password' => 'pendek',
            'password_confirmation' => 'beda',
        ])->assertSessionHasErrorsIn('password', ['password_lama', 'password']);

        $this->actingAs($admin)->put(route('admin.profil.password'), [
            'password_lama' => 'password123',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrorsIn('password', ['password']); // harus berbeda dari password lama

        $this->assertTrue(Hash::check('password123', $admin->fresh()->password));
    }

    public function test_akses_profil_sesuai_role(): void
    {
        $this->get(route('pelanggan.profil.index'))->assertRedirect(route('login'));
        $this->actingAs($this->buatPengguna('admin'))->get(route('pelanggan.profil.index'))->assertForbidden();
        $this->actingAs($this->buatPengguna())->get(route('admin.profil.index'))->assertForbidden();
    }
}
