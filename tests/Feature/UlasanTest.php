<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\Ulasan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\TestHelper;

// Rating & ulasan: pelanggan memberi ulasan untuk pesanan selesai, admin melihat dan membalas
class UlasanTest extends PadelTestCase
{
    use TestHelper;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function pesananSelesai($pelanggan, string $status = Pesanan::STATUS_SELESAI): Pesanan
    {
        return $this->buatPesananLunas($pelanggan, $this->buatLapangan(), [[$this->hariKe(-2), '10:00']], $status);
    }

    private function kirim($pelanggan, Pesanan $pesanan, array $data = [])
    {
        return $this->actingAs($pelanggan)->post(route('pelanggan.ulasan.store', $pesanan), $data + [
            'rating' => 5,
            'teks' => 'Lapangan bersih dan nyaman.',
        ]);
    }

    // ---------- Pelanggan ----------

    public function test_tombol_beri_rating_muncul_hanya_untuk_pesanan_selesai_yang_belum_diulas(): void
    {
        $pelanggan = $this->buatPengguna();
        $selesai = $this->pesananSelesai($pelanggan);
        $lunas = $this->pesananSelesai($pelanggan, Pesanan::STATUS_TERVERIFIKASI);

        $this->actingAs($pelanggan)->get(route('pelanggan.pesanan.index'))
            ->assertOk()
            ->assertSee(route('pelanggan.ulasan.create', $selesai))
            ->assertDontSee(route('pelanggan.ulasan.create', $lunas));

        $this->actingAs($pelanggan)->get(route('pelanggan.pesanan.show', $selesai))->assertOk()->assertSee('Beri Rating');
        $this->actingAs($pelanggan)->get(route('pelanggan.pesanan.show', $lunas))->assertOk()->assertDontSee('Beri Rating');
        $this->actingAs($pelanggan)->get(route('pelanggan.ulasan.create', $selesai))->assertOk()->assertSee('0/100');
    }

    public function test_pelanggan_memberi_rating_dengan_foto(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesananSelesai($pelanggan);

        $this->kirim($pelanggan, $pesanan, ['rating' => 4, 'foto' => UploadedFile::fake()->image('lapangan.jpg')])
            ->assertRedirect(route('pelanggan.pesanan.show', $pesanan))
            ->assertSessionHas('sukses');

        $u = Ulasan::firstOrFail();
        $this->assertSame(4, $u->rating);
        $this->assertSame($pelanggan->id_pengguna, $u->id_pengguna);
        $this->assertStringNotContainsString('/', $u->foto); // hanya nama file
        Storage::disk('public')->assertExists('ulasan/' . $u->foto);
        $this->assertSame(asset('storage/ulasan/' . $u->foto), $u->foto_url);

        // Setelah diulas, tombol hilang dan ulasan tampil
        $this->actingAs($pelanggan)->get(route('pelanggan.pesanan.show', $pesanan))
            ->assertDontSee('Beri Rating')
            ->assertSee('Lapangan bersih dan nyaman.')
            ->assertSee($u->foto_url);
    }

    public function test_foto_webp_diterima_dan_foto_boleh_kosong(): void
    {
        $pelanggan = $this->buatPengguna();

        $this->kirim($pelanggan, $this->pesananSelesai($pelanggan), ['foto' => UploadedFile::fake()->image('a.webp')])
            ->assertSessionHas('sukses');
        $this->kirim($pelanggan, $this->pesananSelesai($pelanggan))->assertSessionHas('sukses');

        $this->assertDatabaseCount('ulasan', 2);
        $this->assertSame(1, Ulasan::whereNull('foto')->count());
    }

    public function test_validasi_rating_teks_dan_foto(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesananSelesai($pelanggan);

        $this->kirim($pelanggan, $pesanan, ['rating' => 0])->assertSessionHasErrors('rating');
        $this->kirim($pelanggan, $pesanan, ['rating' => 6])->assertSessionHasErrors('rating');
        $this->kirim($pelanggan, $pesanan, ['rating' => ''])->assertSessionHasErrors('rating');
        $this->kirim($pelanggan, $pesanan, ['teks' => ''])->assertSessionHasErrors('teks');
        $this->kirim($pelanggan, $pesanan, ['teks' => str_repeat('a', 101)])->assertSessionHasErrors('teks');
        $this->kirim($pelanggan, $pesanan, ['foto' => UploadedFile::fake()->image('besar.jpg')->size(2049)])->assertSessionHasErrors('foto');
        $this->kirim($pelanggan, $pesanan, ['foto' => UploadedFile::fake()->image('a.gif')])->assertSessionHasErrors('foto');
        $this->kirim($pelanggan, $pesanan, ['foto' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertSessionHasErrors('foto');

        $this->assertDatabaseCount('ulasan', 0);

        // Tepat 100 karakter (baris baru \r\n dihitung 1) masih boleh
        $this->kirim($pelanggan, $pesanan, ['teks' => str_repeat('a', 49) . "\r\n" . str_repeat('b', 50)])
            ->assertSessionHasNoErrors()->assertSessionHas('sukses');
    }

    public function test_tolak_pesanan_milik_orang_lain(): void
    {
        $pemilik = $this->buatPengguna();
        $lain = $this->buatPengguna();
        $pesanan = $this->pesananSelesai($pemilik);

        $this->actingAs($lain)->get(route('pelanggan.ulasan.create', $pesanan))->assertForbidden();
        $this->kirim($lain, $pesanan)->assertForbidden();
        $this->assertDatabaseCount('ulasan', 0);
    }

    public function test_tolak_pesanan_yang_belum_selesai(): void
    {
        $pelanggan = $this->buatPengguna();

        foreach ([Pesanan::STATUS_MENUNGGU_PEMBAYARAN, Pesanan::STATUS_TERVERIFIKASI, Pesanan::STATUS_BATAL] as $status) {
            $pesanan = $this->pesananSelesai($pelanggan, $status);

            $this->actingAs($pelanggan)->get(route('pelanggan.ulasan.create', $pesanan))
                ->assertRedirect(route('pelanggan.pesanan.show', $pesanan))->assertSessionHas('galat');
            $this->kirim($pelanggan, $pesanan, ['foto' => UploadedFile::fake()->image('x.jpg')])->assertSessionHas('galat');
        }

        $this->assertDatabaseCount('ulasan', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('ulasan')); // foto tidak tersimpan
    }

    public function test_satu_pesanan_hanya_satu_ulasan(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesananSelesai($pelanggan);

        $this->kirim($pelanggan, $pesanan)->assertSessionHas('sukses');
        $this->kirim($pelanggan, $pesanan, ['rating' => 1, 'teks' => 'Ulasan kedua'])->assertSessionHas('galat');
        $this->actingAs($pelanggan)->get(route('pelanggan.ulasan.create', $pesanan))->assertSessionHas('galat');

        $this->assertDatabaseCount('ulasan', 1);
        $this->assertSame(5, Ulasan::firstOrFail()->rating);
    }

    public function test_admin_tidak_bisa_memakai_route_pelanggan(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesananSelesai($pelanggan);

        $this->kirim($this->buatPengguna('admin'), $pesanan)->assertForbidden();
    }

    // ---------- Admin ----------

    private function ulasanAda($pelanggan, int $rating = 5, ?string $balasan = null): Ulasan
    {
        $pesanan = $this->pesananSelesai($pelanggan);

        return Ulasan::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'id_pengguna' => $pelanggan->id_pengguna,
            'rating' => $rating,
            'teks' => "Ulasan bintang {$rating} " . str_repeat('x', 40),
            'balasan' => $balasan,
            'dibalas_pada' => $balasan ? now() : null,
            'dibuat_pada' => now(),
        ]);
    }

    public function test_admin_melihat_daftar_dan_filter(): void
    {
        $admin = $this->buatPengguna('admin');
        $pelanggan = $this->buatPengguna();
        $a = $this->ulasanAda($pelanggan, 5);
        $b = $this->ulasanAda($pelanggan, 2, 'Terima kasih masukannya.');

        $this->actingAs($admin)->get(route('admin.ulasan.index'))
            ->assertOk()
            ->assertSee($a->pesanan->kode_pesanan)
            ->assertSee($b->pesanan->kode_pesanan)
            ->assertSee('Belum dibalas')
            ->assertSee('Sudah dibalas')
            ->assertSee('Lapangan Tes')
            ->assertSee('>' . \Illuminate\Support\Str::limit($a->teks, 30) . '<', false); // isi sel dipotong 30 karakter

        $this->actingAs($admin)->get(route('admin.ulasan.index', ['status' => 'belum-dibalas']))
            ->assertSee($a->pesanan->kode_pesanan)->assertDontSee($b->pesanan->kode_pesanan);
        $this->actingAs($admin)->get(route('admin.ulasan.index', ['status' => 'sudah-dibalas']))
            ->assertSee($b->pesanan->kode_pesanan)->assertDontSee($a->pesanan->kode_pesanan);
        $this->actingAs($admin)->get(route('admin.ulasan.index', ['bintang' => 2]))
            ->assertSee($b->pesanan->kode_pesanan)->assertDontSee($a->pesanan->kode_pesanan);
        // Nilai filter tidak valid diabaikan
        $this->actingAs($admin)->get(route('admin.ulasan.index', ['status' => 'aneh', 'bintang' => 9]))
            ->assertOk()->assertSee($a->pesanan->kode_pesanan)->assertSee($b->pesanan->kode_pesanan);
    }

    public function test_admin_membalas_dan_mengubah_balasan_lalu_pelanggan_melihatnya(): void
    {
        $admin = $this->buatPengguna('admin');
        $pelanggan = $this->buatPengguna();
        $u = $this->ulasanAda($pelanggan);

        $this->actingAs($admin)->get(route('admin.ulasan.show', $u))->assertOk()->assertSee($u->teks)->assertSee('Kirim Balasan');

        $this->actingAs($admin)->put(route('admin.ulasan.balas', $u), ['balasan' => ''])->assertSessionHasErrors('balasan');
        $this->actingAs($admin)->put(route('admin.ulasan.balas', $u), ['balasan' => str_repeat('a', 501)])->assertSessionHasErrors('balasan');

        $this->actingAs($admin)->put(route('admin.ulasan.balas', $u), ['balasan' => 'Terima kasih sudah bermain!'])
            ->assertRedirect(route('admin.ulasan.show', $u))->assertSessionHas('sukses');
        $u->refresh();
        $this->assertSame('Terima kasih sudah bermain!', $u->balasan);
        $this->assertNotNull($u->dibalas_pada);

        $this->actingAs($admin)->put(route('admin.ulasan.balas', $u), ['balasan' => 'Balasan diperbarui.'])->assertSessionHas('sukses');
        $this->assertSame('Balasan diperbarui.', $u->fresh()->balasan);

        $this->actingAs($pelanggan)->get(route('pelanggan.pesanan.show', $u->id_pesanan))->assertSee('Balasan diperbarui.');
        $this->actingAs($pelanggan)->get(route('pelanggan.pesanan.index'))->assertSee('Balasan diperbarui.');
    }

    public function test_pelanggan_tidak_bisa_membuka_halaman_admin(): void
    {
        $pelanggan = $this->buatPengguna();
        $u = $this->ulasanAda($pelanggan);

        $this->actingAs($pelanggan)->get(route('admin.ulasan.index'))->assertForbidden();
        $this->actingAs($pelanggan)->put(route('admin.ulasan.balas', $u), ['balasan' => 'x'])->assertForbidden();
    }

    public function test_constraint_database_rating_1_sampai_5(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesananSelesai($pelanggan);

        $this->expectException(\Illuminate\Database\QueryException::class);
        Ulasan::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'id_pengguna' => $pelanggan->id_pengguna,
            'rating' => 6,
            'teks' => 'tes',
        ]);
    }
}
