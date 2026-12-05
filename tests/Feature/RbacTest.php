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
        foreach (
            [
                route('admin.pesanan.index'),
                route('pelanggan.keranjang.index'),
                route('pelanggan.dashboard'),
            ] as $url
        ) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_pelanggan_mendapat_403_pada_area_admin(): void
    {
        $pelanggan = $this->buatPengguna('pelanggan');

        $this->actingAs($pelanggan)->get(route('admin.pesanan.index'))->assertForbidden();
        $this->actingAs($pelanggan)->get(route('admin.jenis-lapangan.index'))->assertForbidden();
    }

    public function test_admin_mendapat_403_pada_area_pelanggan(): void
    {
        $admin = $this->buatPengguna('admin');

        $this->actingAs($admin)->get(route('pelanggan.keranjang.index'))->assertForbidden();
    }

    public function test_admin_dapat_membuka_area_admin(): void
    {
        $admin = $this->buatPengguna('admin');

        $this->actingAs($admin)->get(route('admin.pesanan.index'))->assertOk();
    }
}
