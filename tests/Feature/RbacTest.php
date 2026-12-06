<?php

namespace Tests\Feature;

class RbacTest extends PadelTestCase
{
    public function test_guest_dapat_membuka_katalog(): void
    {
        $this->get(route('katalog.index'))->assertOk();
    }

    public function test_guest_dialihkan_ke_login_pada_halaman_terlindungi(): void
    {
        foreach ([
            // ===== route verifikasi dihapus, diganti jadwal & reschedule =====
            route('admin.jadwal.index'),
            route('admin.reschedule.index'),
            route('pelanggan.reschedule.index'),
            route('pelanggan.keranjang.index'),
            route('pelanggan.dashboard'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_pelanggan_mendapat_403_pada_area_admin(): void
    {
        $pelanggan = $this->buatPengguna('pelanggan');

        $this->actingAs($pelanggan)->get(route('admin.jadwal.index'))->assertForbidden();
        $this->actingAs($pelanggan)->get(route('admin.reschedule.index'))->assertForbidden();
        $this->actingAs($pelanggan)->get(route('admin.jenis-lapangan.index'))->assertForbidden();
    }

    public function test_admin_mendapat_403_pada_area_pelanggan(): void
    {
        $admin = $this->buatPengguna('admin');

        $this->actingAs($admin)->get(route('pelanggan.keranjang.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('pelanggan.reschedule.index'))->assertForbidden();
    }

    public function test_admin_dapat_membuka_area_admin(): void
    {
        $admin = $this->buatPengguna('admin');
        $this->actingAs($admin)->get(route('admin.jadwal.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.reschedule.index'))->assertOk();
    }

    public function test_route_verifikasi_pembayaran_sudah_dihapus(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.verifikasi.index'));
        $this->actingAs($this->buatPengguna('admin'))->get('/admin/verifikasi')->assertNotFound();
    }
}
