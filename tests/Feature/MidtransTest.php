<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\Transaksi;
use App\Services\MidtransService;
use Carbon\Carbon;
use Tests\Feature\Concerns\TestHelper;

/**
 * Pembayaran Midtrans. Tidak ada pemanggilan internet:
 * kirimKeSnap() dan statusTransaksi() selalu di-mock (midtrans-php memakai curl sendiri,
 * sehingga Http::fake tidak bisa mencegatnya).
 */
class MidtransTest extends PadelTestCase
{
    use TestHelper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aturKunciMidtransTes();
    }

    private function kirimNotifikasi(array $isi)
    {
        return $this->postJson(route('midtrans.notifikasi'), $isi);
    }

    private function notifikasiSah(Pesanan $pesanan, string $status = 'settlement', string $kode = '200'): array
    {
        $gross = number_format($pesanan->total_harga, 2, '.', '');

        return [
            'order_id' => $pesanan->kode_pesanan,
            'status_code' => $kode,
            'gross_amount' => $gross,
            'transaction_status' => $status,
            'signature_key' => $this->signature($pesanan->kode_pesanan, $kode, $gross),
        ];
    }

    // ---------- Snap token ----------

    public function test_membuat_snap_token_dengan_expiry_selaras_batas_bayar(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());
        $params = null;
        $this->mockMidtrans(null, function ($p) use (&$params) { $params = $p; });

        $respons = $this->actingAs($pelanggan)->postJson(route('pelanggan.pesanan.bayar', $pesanan))->assertOk();

        $this->assertNotEmpty($respons->json('token'));
        $this->assertSame($respons->json('token'), $pesanan->fresh()->snap_token);
        $this->assertSame($pesanan->kode_pesanan, $params['transaction_details']['order_id']);
        $this->assertSame(100000, $params['transaction_details']['gross_amount']);
        $this->assertSame(100000, array_sum(array_column($params['item_details'], 'price')));

        // Kedaluwarsa Midtrans (start_time + duration) tidak boleh melewati batas_bayar
        $mulai = Carbon::createFromFormat('Y-m-d H:i:s O', $params['expiry']['start_time']);
        $akhir = $mulai->copy()->addMinutes($params['expiry']['duration']);
        $this->assertSame('minute', $params['expiry']['unit']);
        $this->assertTrue($akhir->lte($pesanan->batas_bayar), 'Expiry Midtrans melewati batas_bayar');
        $this->assertGreaterThanOrEqual(29, $params['expiry']['duration']);

        // Data pelanggan, nama item, dan alamat kembali setelah bayar
        $this->assertSame($pelanggan->email, $params['customer_details']['email']);
        $this->assertSame($pesanan->nama_pemesan, $params['customer_details']['first_name']);
        $this->assertSame($pesanan->no_telepon_pemesan, $params['customer_details']['phone']);
        $this->assertSame(route('pelanggan.pesanan.cek', $pesanan), $params['callbacks']['finish']);
        foreach ($params['item_details'] as $item) {
            $this->assertLessThanOrEqual(50, strlen($item['name']));
            $this->assertSame(1, $item['quantity']);
        }
    }

    public function test_bayar_dibalas_502_bila_snap_gagal_dan_token_tidak_disimpan(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());
        $this->mockMidtrans()->shouldReceive('kirimKeSnap')->andThrow(new \RuntimeException('timeout'));

        $this->actingAs($pelanggan)->postJson(route('pelanggan.pesanan.bayar', $pesanan))
            ->assertStatus(502)
            ->assertJson(['pesan' => 'Gagal menghubungi layanan pembayaran. Coba lagi beberapa saat.']);

        $this->assertNull($pesanan->fresh()->snap_token);
    }

    public function test_klik_bayar_kedua_memakai_token_yang_sama(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());
        $panggilan = 0;
        $this->mockMidtrans(null, function () use (&$panggilan) { $panggilan++; });

        $token1 = $this->actingAs($pelanggan)->postJson(route('pelanggan.pesanan.bayar', $pesanan))->json('token');
        $token2 = $this->actingAs($pelanggan)->postJson(route('pelanggan.pesanan.bayar', $pesanan))->json('token');

        $this->assertSame($token1, $token2);
        $this->assertSame(1, $panggilan);
    }

    public function test_bayar_ditolak_bila_batas_lewat_sudah_lunas_atau_bukan_milik_sendiri(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());
        $this->mockMidtrans();

        $this->actingAs($this->buatPengguna())->postJson(route('pelanggan.pesanan.bayar', $pesanan))->assertForbidden();

        $pesanan->update(['batas_bayar' => now()->subMinute()]);
        $this->actingAs($pelanggan)->postJson(route('pelanggan.pesanan.bayar', $pesanan))
            ->assertStatus(422)->assertJson(['pesan' => 'Batas waktu pembayaran sudah lewat.']);

        $pesanan->update(['batas_bayar' => now()->addMinutes(20), 'status_pesanan' => Pesanan::STATUS_TERVERIFIKASI]);
        $this->actingAs($pelanggan)->postJson(route('pelanggan.pesanan.bayar', $pesanan))->assertStatus(422);
        $this->assertNull($pesanan->fresh()->snap_token);
    }

    public function test_bayar_menolak_bila_kunci_midtrans_belum_diisi(): void
    {
        config(['midtrans.server_key' => null]);
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());

        $this->actingAs($pelanggan)->postJson(route('pelanggan.pesanan.bayar', $pesanan))->assertStatus(503);
    }

    public function test_halaman_pesanan_memuat_snap_js_sandbox_dan_client_key(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());

        $this->actingAs($pelanggan)->get(route('pelanggan.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('https://app.sandbox.midtrans.com/snap/snap.js', false)
            ->assertSee('SB-Mid-client-KUNCI-TES', false)
            ->assertSee('Bayar sekarang')
            ->assertDontSee('Kirim Bukti')
            ->assertDontSee('SB-Mid-server-KUNCI-TES', false); // server key tidak boleh bocor ke browser
    }

    // ---------- Webhook ----------

    public function test_webhook_sah_membuat_pesanan_lunas_dan_mencatat_transaksi(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $this->mockMidtrans($this->statusMidtrans($pesanan, 'settlement', ['transaction_id' => 'trx-123', 'payment_type' => 'qris']));

        $this->kirimNotifikasi($this->notifikasiSah($pesanan))->assertOk()->assertJson(['hasil' => 'lunas']);

        $pesanan->refresh();
        $this->assertSame(Pesanan::STATUS_TERVERIFIKASI, $pesanan->status_pesanan);
        $this->assertDatabaseHas('transaksi', [
            'id_pesanan' => $pesanan->id_pesanan,
            'metode_pembayaran' => 'midtrans',
            'jumlah_bayar' => 100000,
            'id_transaksi_midtrans' => 'trx-123',
            'tipe_pembayaran' => 'qris',
            'id_admin' => null,
        ]);
    }

    public function test_webhook_dengan_signature_palsu_ditolak(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $this->partialMock(MidtransService::class, function ($mock) {
            $mock->shouldNotReceive('statusTransaksi');
        });

        $isi = $this->notifikasiSah($pesanan);
        $isi['signature_key'] = hash('sha512', 'palsu');
        $this->kirimNotifikasi($isi)->assertForbidden();

        $isi = $this->notifikasiSah($pesanan);
        $isi['gross_amount'] = '1.00'; // nominal diubah, signature lama jadi tidak cocok
        $this->kirimNotifikasi($isi)->assertForbidden();

        unset($isi['signature_key']);
        $this->kirimNotifikasi($isi)->assertForbidden();

        $this->assertSame(Pesanan::STATUS_MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan);
        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_signature_dihitung_sha512_order_status_gross_serverkey(): void
    {
        $layanan = app(MidtransService::class);
        $data = ['order_id' => 'PCABC', 'status_code' => '200', 'gross_amount' => '100000.00'];
        $data['signature_key'] = hash('sha512', 'PCABC' . '200' . '100000.00' . 'SB-Mid-server-KUNCI-TES');

        $this->assertTrue($layanan->signatureValid($data));

        config(['midtrans.server_key' => 'kunci-lain']);
        $this->assertFalse($layanan->signatureValid($data));
    }

    public function test_notifikasi_ganda_tidak_merusak_data(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $this->mockMidtrans($this->statusMidtrans($pesanan, 'settlement', ['transaction_id' => 'trx-sama']));

        $this->kirimNotifikasi($this->notifikasiSah($pesanan))->assertOk();
        $this->kirimNotifikasi($this->notifikasiSah($pesanan))->assertOk();
        $this->kirimNotifikasi($this->notifikasiSah($pesanan))->assertOk();

        $this->assertSame(1, Transaksi::where('id_pesanan', $pesanan->id_pesanan)->count());
        $this->assertSame(Pesanan::STATUS_TERVERIFIKASI, $pesanan->fresh()->status_pesanan);
    }

    public function test_notifikasi_settlement_ulang_untuk_pesanan_selesai_tidak_mengubah_apa_pun(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $layanan = app(MidtransService::class);
        $layanan->terapkanStatus($pesanan, $this->statusMidtrans($pesanan, 'settlement', ['transaction_id' => 'trx-awal']));
        $pesanan->update(['status_pesanan' => Pesanan::STATUS_SELESAI]);

        $hasil = $layanan->terapkanStatus($pesanan, $this->statusMidtrans($pesanan, 'settlement', ['transaction_id' => 'trx-ulang']));

        $this->assertSame(MidtransService::HASIL_LUNAS, $hasil);
        $this->assertSame(Pesanan::STATUS_SELESAI, $pesanan->fresh()->status_pesanan);
        $this->assertSame('trx-awal', Transaksi::where('id_pesanan', $pesanan->id_pesanan)->value('id_transaksi_midtrans'));
    }

    public function test_notifikasi_expire_setelah_lunas_diabaikan(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $layanan = app(MidtransService::class);

        $layanan->terapkanStatus($pesanan, $this->statusMidtrans($pesanan, 'settlement'));
        $hasil = $layanan->terapkanStatus($pesanan, $this->statusMidtrans($pesanan, 'expire'));

        $this->assertSame(MidtransService::HASIL_DIABAIKAN, $hasil);
        $this->assertSame(Pesanan::STATUS_TERVERIFIKASI, $pesanan->fresh()->status_pesanan);
        $this->assertTrue((bool) $pesanan->detail()->first()->aktif);
    }

    public function test_expire_membatalkan_pesanan_dan_membuka_jadwal(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $this->mockMidtrans($this->statusMidtrans($pesanan, 'expire'));

        $this->kirimNotifikasi($this->notifikasiSah($pesanan, 'expire', '407'))->assertOk();

        $pesanan->refresh();
        $this->assertSame(Pesanan::STATUS_BATAL, $pesanan->status_pesanan);
        $this->assertSame('kedaluwarsa', $pesanan->alasan_batal);
        $this->assertFalse((bool) $pesanan->detail()->first()->aktif);
    }

    public function test_cancel_deny_dan_failure_membatalkan_dengan_catatan(): void
    {
        foreach (['cancel', 'deny', 'failure'] as $i => $status) {
            $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan(), sprintf('%02d:00', 10 + $i));
            $hasil = app(MidtransService::class)->terapkanStatus($pesanan, $this->statusMidtrans($pesanan, $status));

            $pesanan->refresh();
            $this->assertSame(MidtransService::HASIL_BATAL, $hasil);
            $this->assertSame('ditolak', $pesanan->alasan_batal);
            $this->assertStringContainsString($status, $pesanan->catatan_batal);
            $this->assertFalse((bool) $pesanan->detail()->first()->aktif);
        }
    }

    public function test_pending_dan_capture_challenge_tidak_mengubah_pesanan(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $layanan = app(MidtransService::class);

        $this->assertSame(MidtransService::HASIL_PENDING, $layanan->terapkanStatus($pesanan, $this->statusMidtrans($pesanan, 'pending')));
        $this->assertSame(MidtransService::HASIL_PENDING, $layanan->terapkanStatus($pesanan,
            $this->statusMidtrans($pesanan, 'capture', ['fraud_status' => 'challenge'])));
        $this->assertSame(Pesanan::STATUS_MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan);
    }

    public function test_nominal_atau_order_id_tidak_cocok_diabaikan(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $layanan = app(MidtransService::class);

        $this->assertSame(MidtransService::HASIL_DIABAIKAN,
            $layanan->terapkanStatus($pesanan, $this->statusMidtrans($pesanan, 'settlement', ['gross_amount' => '1000.00'])));
        $this->assertSame(MidtransService::HASIL_DIABAIKAN,
            $layanan->terapkanStatus($pesanan, $this->statusMidtrans($pesanan, 'settlement', ['order_id' => 'PCLAIN'])));
        $this->assertSame(Pesanan::STATUS_MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan);
    }

    public function test_webhook_untuk_pesanan_tak_dikenal_dibalas_200(): void
    {
        $this->partialMock(MidtransService::class, fn($m) => $m->shouldNotReceive('statusTransaksi'));
        $gross = '5000.00';

        $this->kirimNotifikasi([
            'order_id' => 'TIDAK-ADA',
            'status_code' => '200',
            'gross_amount' => $gross,
            'signature_key' => $this->signature('TIDAK-ADA', '200', $gross),
        ])->assertOk();
    }

    public function test_webhook_dibalas_500_bila_status_api_gagal_agar_midtrans_mengulang(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $this->mockMidtrans(new \RuntimeException('timeout'));

        $this->kirimNotifikasi($this->notifikasiSah($pesanan))->assertStatus(500);
        $this->assertSame(Pesanan::STATUS_MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan);
    }

    public function test_route_webhook_dikecualikan_dari_csrf(): void
    {
        // Saat tes, middleware CSRF Laravel memang dilewati; jadi yang dicek adalah daftar pengecualiannya
        $middleware = app(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $cek = (new \ReflectionClass($middleware))->getMethod('inExceptArray');
        $request = \Illuminate\Http\Request::create('/midtrans/notifikasi', 'POST');

        $this->assertTrue($cek->invoke($middleware, $request));
    }

    public function test_middleware_csrf_aktif_meloloskan_webhook_tetapi_tetap_menjaga_route_lain(): void
    {
        // Middleware CSRF yang dipakai grup "web" di Laravel 13, dengan pengecualian mode tes dimatikan
        $middleware = new class(app(), app('encrypter')) extends \Illuminate\Foundation\Http\Middleware\PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };
        $lanjut = fn() => response('lolos');

        // Webhook dari server Midtrans: tanpa token, tanpa cookie, tanpa Sec-Fetch-Site
        // (sesi dipasang seperti yang dilakukan StartSession di grup "web" sebelum middleware CSRF)
        $webhook = \Illuminate\Http\Request::create('/midtrans/notifikasi', 'POST', ['order_id' => 'X']);
        $webhook->setLaravelSession(app('session.store'));
        $this->assertSame('lolos', $middleware->handle($webhook, $lanjut)->getContent());

        // Kontrol: route POST lain tanpa token tetap ditolak
        $lain = \Illuminate\Http\Request::create('/logout', 'POST');
        $lain->setLaravelSession(app('session.store'));
        $this->expectException(\Illuminate\Session\TokenMismatchException::class);
        $middleware->handle($lain, $lanjut);
    }

    // ---------- Sinkronisasi saat pelanggan kembali ----------

    public function test_cek_status_saat_kembali_dari_midtrans_menjadi_lunas(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());
        $this->mockMidtrans($this->statusMidtrans($pesanan, 'settlement'));

        $this->actingAs($pelanggan)->get(route('pelanggan.pesanan.cek', $pesanan))
            ->assertRedirect(route('pelanggan.pesanan.show', $pesanan))
            ->assertSessionHas('sukses');

        $this->assertSame(Pesanan::STATUS_TERVERIFIKASI, $pesanan->fresh()->status_pesanan);
    }

    public function test_cek_status_belum_ada_transaksi_dan_akses_orang_lain(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());
        $this->mockMidtrans(null); // 404 di Midtrans

        $this->actingAs($pelanggan)->get(route('pelanggan.pesanan.cek', $pesanan))->assertSessionHas('galat');
        $this->actingAs($this->buatPengguna())->get(route('pelanggan.pesanan.cek', $pesanan))->assertForbidden();
        $this->assertSame(Pesanan::STATUS_MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan);
    }

    public function test_pelanggan_tidak_bisa_membatalkan_pesanan_yang_ternyata_sudah_dibayar(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());
        $pesanan->update(['snap_token' => 'token-lama']);
        $this->mockMidtrans($this->statusMidtrans($pesanan, 'settlement'));

        $this->actingAs($pelanggan)->patch(route('pelanggan.pesanan.batal', $pesanan))->assertSessionHas('galat');

        $this->assertSame(Pesanan::STATUS_TERVERIFIKASI, $pesanan->fresh()->status_pesanan);
    }

    public function test_cek_status_pending_dan_expire_memberi_pesan_yang_sesuai(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());

        $this->mockMidtrans($this->statusMidtrans($pesanan, 'pending'));
        $this->actingAs($pelanggan)->get(route('pelanggan.pesanan.cek', $pesanan))
            ->assertSessionHas('galat', 'Pembayaran belum diterima. Selesaikan pembayaran lalu cek status lagi.');
        $this->assertSame(Pesanan::STATUS_MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan);

        $this->mockMidtrans($this->statusMidtrans($pesanan, 'expire'));
        $this->actingAs($pelanggan)->get(route('pelanggan.pesanan.cek', $pesanan))
            ->assertSessionHas('galat', 'Pembayaran tidak berhasil atau kedaluwarsa. Pesanan dibatalkan.');
        $this->assertSame(Pesanan::STATUS_BATAL, $pesanan->fresh()->status_pesanan);
    }

    public function test_pelanggan_membatalkan_pesanan_pending_dan_transaksi_midtrans_dihentikan(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());
        $pesanan->update(['snap_token' => 'token-lama']);
        $this->mockMidtrans($this->statusMidtrans($pesanan, 'pending'))
            ->shouldReceive('kedaluwarsakan')->once()->with($pesanan->kode_pesanan);

        $this->actingAs($pelanggan)->patch(route('pelanggan.pesanan.batal', $pesanan))
            ->assertSessionHas('sukses', 'Pesanan dibatalkan.');

        $pesanan->refresh();
        $this->assertSame(Pesanan::STATUS_BATAL, $pesanan->status_pesanan);
        $this->assertSame('pelanggan', $pesanan->alasan_batal);
        $this->assertFalse((bool) $pesanan->detail()->first()->aktif);
    }

    public function test_pelanggan_membatalkan_pesanan_yang_belum_membuka_snap(): void
    {
        $pelanggan = $this->buatPengguna();
        $pesanan = $this->pesanSesi($pelanggan, $this->buatLapangan());
        $this->partialMock(MidtransService::class, function ($mock) {
            $mock->shouldNotReceive('statusTransaksi');
            $mock->shouldNotReceive('kedaluwarsakan');
        });

        $this->actingAs($pelanggan)->patch(route('pelanggan.pesanan.batal', $pesanan))->assertSessionHas('sukses');

        $this->assertSame(Pesanan::STATUS_BATAL, $pesanan->fresh()->status_pesanan);
        // Pesanan yang sudah batal tidak bisa dibatalkan lagi
        $this->actingAs($pelanggan)->patch(route('pelanggan.pesanan.batal', $pesanan))
            ->assertSessionHas('galat', 'Pesanan ini tidak dapat dibatalkan.');
    }

    // ---------- Scheduler pesanan:batalkan-kedaluwarsa ----------

    public function test_scheduler_tidak_membatalkan_pesanan_yang_sudah_settlement(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $pesanan->update(['snap_token' => 'tok', 'batas_bayar' => now()->subMinutes(10)]);
        $this->mockMidtrans($this->statusMidtrans($pesanan, 'settlement'))
            ->shouldNotReceive('kedaluwarsakan');

        $this->artisan('pesanan:batalkan-kedaluwarsa')->assertExitCode(0);

        $this->assertSame(Pesanan::STATUS_TERVERIFIKASI, $pesanan->fresh()->status_pesanan);
    }

    public function test_scheduler_menunggu_masa_tenggang_untuk_pembayaran_pending(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $pesanan->update(['snap_token' => 'tok', 'batas_bayar' => now()->subMinutes(2)]);
        // Transaksi di Midtrans dihentikan tepat satu kali, yaitu saat pesanan akhirnya dibatalkan
        $this->mockMidtrans($this->statusMidtrans($pesanan, 'pending'))
            ->shouldReceive('kedaluwarsakan')->once()->with($pesanan->kode_pesanan);

        $this->artisan('pesanan:batalkan-kedaluwarsa')->assertExitCode(0);
        $this->assertSame(Pesanan::STATUS_MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan);

        // Lewat masa tenggang (5 menit): dibatalkan
        $pesanan->update(['batas_bayar' => now()->subMinutes(10)]);
        $this->artisan('pesanan:batalkan-kedaluwarsa')->assertExitCode(0);
        $this->assertSame(Pesanan::STATUS_BATAL, $pesanan->fresh()->status_pesanan);
        $this->assertFalse((bool) $pesanan->detail()->first()->aktif);
    }

    public function test_scheduler_tanpa_kunci_midtrans_menunggu_masa_tenggang_untuk_pesanan_yang_membuka_snap(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $pesanan->update(['snap_token' => 'tok', 'batas_bayar' => now()->subMinutes(2)]);
        config(['midtrans.server_key' => null, 'midtrans.client_key' => null]);
        $this->partialMock(MidtransService::class, fn($m) => $m->shouldNotReceive('statusTransaksi'));

        // Masih dalam masa tenggang: belum dibatalkan
        $this->artisan('pesanan:batalkan-kedaluwarsa')->assertExitCode(0);
        $this->assertSame(Pesanan::STATUS_MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan);

        // Lewat masa tenggang: dibatalkan
        $pesanan->update(['batas_bayar' => now()->subMinutes(10)]);
        $this->artisan('pesanan:batalkan-kedaluwarsa')->assertExitCode(0);
        $this->assertSame(Pesanan::STATUS_BATAL, $pesanan->fresh()->status_pesanan);
        $this->assertSame('kedaluwarsa', $pesanan->fresh()->alasan_batal);
    }

    public function test_scheduler_membatalkan_pesanan_yang_belum_pernah_membuka_snap(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        $pesanan->update(['batas_bayar' => now()->subMinute()]);
        $this->partialMock(MidtransService::class, function ($m) {
            $m->shouldNotReceive('statusTransaksi');
            $m->shouldNotReceive('kedaluwarsakan'); // belum ada transaksi di Midtrans
        });

        $this->artisan('pesanan:batalkan-kedaluwarsa')->assertExitCode(0);

        $this->assertSame(Pesanan::STATUS_BATAL, $pesanan->fresh()->status_pesanan);
    }

    // ---------- Halaman admin ----------

    public function test_detail_pesanan_admin_tidak_lagi_menampilkan_bukti_dan_verifikator(): void
    {
        $pesanan = $this->pesanSesi($this->buatPengguna(), $this->buatLapangan());
        app(MidtransService::class)->terapkanStatus($pesanan, $this->statusMidtrans($pesanan, 'settlement', ['transaction_id' => 'trx-admin']));

        $this->actingAs($this->buatPengguna('admin'))->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Otomatis (Midtrans)')
            ->assertSee('trx-admin')
            ->assertDontSee('Bukti Pembayaran')
            ->assertDontSee('Diverifikasi Oleh');
    }

    public function test_status_menunggu_verifikasi_tidak_tampil_lagi_di_dasbor_dan_tab(): void
    {
        $pelanggan = $this->buatPengguna();
        $this->pesanSesi($pelanggan, $this->buatLapangan());
        $admin = $this->buatPengguna('admin');

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee('Menunggu Verifikasi')->assertSee('Menunggu Pembayaran')->assertSee('Reschedule Menunggu');
        $this->actingAs($admin)->get(route('admin.pesanan.index', ['status' => 'menunggu-pembayaran']))->assertOk()
            ->assertDontSee('Menunggu Verifikasi')->assertSee('Menunggu Pembayaran');
        $this->actingAs($pelanggan)->get(route('pelanggan.dashboard'))->assertOk()
            ->assertDontSee('Menunggu verifikasi')->assertSee('Lunas');
        $this->actingAs($pelanggan)->get(route('pelanggan.pesanan.index'))->assertOk();
    }
}
