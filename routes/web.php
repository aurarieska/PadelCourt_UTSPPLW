
<?php

use App\Http\Controllers\Admin\JenisLapanganController;
use App\Http\Controllers\RegistrasiController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LapanganController;
use App\Http\Controllers\Admin\PesananController;
use App\Http\Controllers\Admin\WalkInController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\Pelanggan\DashboardController as PelangganDashboardController;
use App\Http\Controllers\Pelanggan\KeranjangController;
use App\Http\Controllers\Pelanggan\PemesananController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AlatController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PenjualanController;
use App\Http\Controllers\Admin\RestockController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\Admin\JadwalController;
use App\Http\Controllers\Admin\RescheduleController as AdminRescheduleController;
use App\Http\Controllers\MidtransNotifikasiController;
use App\Http\Controllers\Pelanggan\RescheduleController as PelangganRescheduleController;
use App\Http\Controllers\Admin\UlasanController as AdminUlasanController;
use App\Http\Controllers\Pelanggan\UlasanController as PelangganUlasanController;

Route::get('/', function () {
    if (auth()->check() && auth()->user()->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('katalog.index');
})->name('beranda');

// Pengguna yang belum login
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'tampilLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.proses');
    Route::get('/register', [RegistrasiController::class, 'tampil'])->name('register');
    Route::post('/register', [RegistrasiController::class, 'simpan'])->name('register.proses');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ===== Webhook Midtrans (tanpa login, tanpa CSRF; dicek lewat signature_key) =====
Route::post('/midtrans/notifikasi', MidtransNotifikasiController::class)->name('midtrans.notifikasi');

// Katalog
Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog.index');
Route::get('/katalog/{lapangan}', [KatalogController::class, 'show'])->name('katalog.show');

// Area admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // CRUD lapangan
    Route::resource('lapangan', LapanganController::class)
        ->except(['show'])
        ->parameters(['lapangan' => 'lapangan']);

    // Pesanan walk-in
    Route::get('/walk-in', [WalkInController::class, 'create'])->name('walkin.create');
    Route::get('/walk-in/ketersediaan', [WalkInController::class, 'ketersediaan'])->name('walkin.ketersediaan');
    Route::post('/walk-in', [WalkInController::class, 'store'])->name('walkin.store');

    // Semua pesanan
    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan/{pesanan}', [PesananController::class, 'show'])->name('pesanan.show');
    Route::patch('/pesanan/{pesanan}/selesai', [PesananController::class, 'selesai'])->name('pesanan.selesai');

    // M1 Jenis Lapangan
    Route::resource('jenis-lapangan', JenisLapanganController::class)
        ->except(['show'])
        ->parameters(['jenis-lapangan' => 'jenis']);

    // Profil admin
    Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
    Route::put('/profil', [ProfilController::class, 'updateIdentitas'])->name('profil.identitas');
    Route::put('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');

    Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal.index');
    Route::get('/reschedule', [AdminRescheduleController::class, 'index'])->name('reschedule.index');
    Route::patch('/reschedule/{reschedule}/setujui', [AdminRescheduleController::class, 'setujui'])->name('reschedule.setujui');
    Route::patch('/reschedule/{reschedule}/tolak', [AdminRescheduleController::class, 'tolak'])->name('reschedule.tolak');

    // M3 Alat
    Route::resource('alat', AlatController::class)->except(['show']);

    // T4 Penjualan alat (stok berkurang)
    Route::resource('penjualan', PenjualanController::class)->only(['index', 'create', 'store', 'show']);

    // T5 Restock (stok bertambah)
    Route::resource('restock', RestockController::class)->only(['index', 'create', 'store']);

    // Laporan Query Builder
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');

    // Rating & ulasan pelanggan
    Route::get('/ulasan', [AdminUlasanController::class, 'index'])->name('ulasan.index');
    Route::get('/ulasan/{ulasan}', [AdminUlasanController::class, 'show'])->name('ulasan.show');
    Route::put('/ulasan/{ulasan}/balas', [AdminUlasanController::class, 'balas'])->name('ulasan.balas');

});

// Area pelanggan
Route::middleware(['auth', 'role:pelanggan'])->group(function () {
    Route::get('/lapangan', [PelangganController::class, 'lapangan'])->name('pelanggan.lapangan');
});

Route::middleware(['auth', 'role:pelanggan'])->name('pelanggan.')->group(function () {
    Route::get('/akun', [PelangganDashboardController::class, 'index'])->name('dashboard');

    Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
    Route::post('/keranjang', [KeranjangController::class, 'store'])->name('keranjang.store');
    Route::delete('/keranjang/{keranjang}', [KeranjangController::class, 'destroy'])->name('keranjang.destroy');

    Route::post('/checkout', [PemesananController::class, 'checkout'])->name('checkout');
    Route::get('/pesanan-saya', [PemesananController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan-saya/{pesanan}', [PemesananController::class, 'show'])->name('pesanan.show');
    Route::post('/pesanan-saya/{pesanan}/bayar', [PemesananController::class, 'bayar'])->name('pesanan.bayar');
    Route::patch('/pesanan-saya/{pesanan}/batal', [PemesananController::class, 'batal'])->name('pesanan.batal');

    // Profil pelanggan
    Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
    Route::put('/profil', [ProfilController::class, 'updateIdentitas'])->name('profil.identitas');
    Route::put('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');

    Route::get('/pesanan-saya/{pesanan}/cek', [PemesananController::class, 'cek'])->name('pesanan.cek');
    Route::get('/reschedule', [PelangganRescheduleController::class, 'index'])->name('reschedule.index');
    Route::get('/reschedule/ketersediaan', [PelangganRescheduleController::class, 'ketersediaan'])->name('reschedule.ketersediaan');
    Route::get('/pesanan-saya/{pesanan}/reschedule', [PelangganRescheduleController::class, 'create'])->name('reschedule.create');
    Route::post('/pesanan-saya/{pesanan}/reschedule', [PelangganRescheduleController::class, 'store'])->name('reschedule.store');

    // Rating & ulasan untuk pesanan yang sudah selesai
    Route::get('/pesanan-saya/{pesanan}/ulasan', [PelangganUlasanController::class, 'create'])->name('ulasan.create');
    Route::post('/pesanan-saya/{pesanan}/ulasan', [PelangganUlasanController::class, 'store'])->name('ulasan.store');
});
