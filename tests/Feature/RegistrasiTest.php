<?php

namespace Tests\Feature;

use App\Models\Pengguna;

class RegistrasiTest extends PadelTestCase
{
    private function dataValid(array $ubah = []): array
    {
        return $ubah + [
            'nama_pengguna' => 'Dewi Tes',
            'email' => 'dewi@test.com',
            'no_telepon' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ];
    }

    public function test_registrasi_membuat_akun_pelanggan(): void
    {
        $this->post(route('register.proses'), $this->dataValid())->assertRedirect(route('login'));

        $this->assertSame('pelanggan', Pengguna::where('email', 'dewi@test.com')->first()->role);
    }

    public function test_pendaftar_tidak_dapat_memilih_role_admin(): void
    {
        $this->post(route('register.proses'), $this->dataValid(['id_role' => 1, 'role' => 'admin']));

        $this->assertSame('pelanggan', Pengguna::where('email', 'dewi@test.com')->first()->role);
    }

    public function test_email_duplikat_ditolak(): void
    {
        $this->buatPengguna('pelanggan');
        $ada = Pengguna::first();

        $this->post(route('register.proses'), $this->dataValid(['email' => $ada->email]))
            ->assertSessionHasErrors('email');
    }

    public function test_konfirmasi_password_harus_sama(): void
    {
        $this->post(route('register.proses'), $this->dataValid(['password_confirmation' => 'beda']))
            ->assertSessionHasErrors('password');
    }
}
