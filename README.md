# PadelCourt - Sistem Reservasi Lapangan Padel

Aplikasi web untuk memesan sesi lapangan padel (per 1 jam), membayar lewat QRIS, dan membeli perlengkapan
di tempat. Dibuat dengan Laravel dan PostgreSQL untuk tugas UAS mata kuliah Pengembangan Perangkat Lunak Web (Framework).

## 1. Anggota dan Pembagian Peran

| Nama | NIM | Peran | Master | Transaksi | Bagian yang dikerjakan |
|---|---|---|---|---|---|
| Aura Rieska Maharani | 434241051 | Repo, autentikasi, RBAC | M1 Jenis Lapangan | T2 Verifikasi pembayaran, T3 Walk-in | Tabel `roles`, middleware `CekRole`, registrasi, seeder akun, scheduler 30 menit, dashboard admin, pengujian |
| Rifdatus Shidqiyya | 434251080 | Tampilan dan alur pelanggan | M2 Lapangan | T1 Pemesanan | Layout pelanggan/guest, katalog publik, dashboard pelanggan, keranjang, checkout, unggah bukti |
| Caryn Sombo Datu Kalambe' Saranga' | 434251093 | Dokumen, laporan, stok | M3 Alat | T4 Penjualan alat, T5 Restock | Laporan Query Builder, README, ERD, matriks hak akses |

## 2. Teknologi

Laravel 13, PHP 8.5, PostgreSQL, Blade, Tailwind CSS (CDN), PHPUnit.

## 3. Ringkasan Fitur

- **Guest**: melihat katalog dan ketersediaan sesi, registrasi, login.
- **Pelanggan (Role 2)**: memilih sesi, keranjang, checkout, unggah bukti bayar QRIS, riwayat dan pembatalan pesanan, dashboard akun.
- **Admin (Role 1)**: mengelola data master (Jenis Lapangan, Lapangan, Alat), memverifikasi pembayaran, pesanan walk-in, penjualan alat, restock, laporan.
- Pesanan yang tidak dibayar dalam 30 menit dibatalkan otomatis oleh scheduler dan jadwalnya dibuka kembali.

## 4. ERD

```mermaid
erDiagram
    roles ||--o{ pengguna : "dimiliki"
    pengguna ||--o{ pesanan : "membuat"
    pengguna ||--o{ keranjang : "memiliki"
    pengguna ||--o{ transaksi : "memverifikasi (admin)"
    pengguna ||--o{ penjualan : "mencatat (admin)"
    pengguna ||--o{ restock : "mencatat (admin)"
    jenis_lapangan ||--o{ lapangan : "mengelompokkan"
    lapangan ||--o{ keranjang : "dipilih"
    lapangan ||--o{ detail_pesanan : "dipesan"
    pesanan ||--|{ detail_pesanan : "berisi"
    pesanan ||--o| transaksi : "dibayar"
    pesanan ||--o{ penjualan : "terkait (opsional)"
    penjualan ||--|{ detail_penjualan : "berisi"
    alat ||--o{ detail_penjualan : "dijual"
    alat ||--o{ restock : "ditambah"

    roles { int id_role PK
            string nama_role }
    pengguna { int id_pengguna PK
               string nama_pengguna
               string email
               string password
               string no_telepon
               int id_role FK }
    jenis_lapangan { int id_jenis PK
                     string nama_jenis
                     text keterangan }
    lapangan { int id_lapangan PK
               string nama_lapangan
               int id_jenis FK
               int harga_per_sesi
               text deskripsi
               string foto
               string status_lapangan }
    keranjang { int id_keranjang PK
                int id_pengguna FK
                int id_lapangan FK
                date tanggal_main
                time jam_mulai
                int harga_satuan }
    pesanan { int id_pesanan PK
              string kode_pesanan
              int id_pengguna FK
              string nama_pemesan
              string jenis_pesanan
              timestamp batas_bayar
              int total_harga
              string status_pesanan
              string alasan_batal }
    detail_pesanan { int id_detail_pesanan PK
                     int id_pesanan FK
                     int id_lapangan FK
                     date tanggal_main
                     time jam_mulai
                     int harga_satuan
                     boolean aktif }
    transaksi { int id_transaksi PK
                int id_pesanan FK
                int id_admin FK
                timestamp tanggal_bayar
                string metode_pembayaran
                int jumlah_bayar
                string bukti_bayar
                timestamp tanggal_verifikasi }
    alat { int id_alat PK
           string nama_alat
           int harga
           int stok }
    penjualan { int id_penjualan PK
                int id_pesanan FK
                int id_admin FK
                timestamp tanggal_jual
                int total_harga }
    detail_penjualan { int id_detail_penjualan PK
                       int id_penjualan FK
                       int id_alat FK
                       int jumlah
                       int harga_satuan }
    restock { int id_restock PK
              int id_alat FK
              int id_admin FK
              int jumlah
              timestamp tanggal_restock
              string catatan }
```

## 5. Matriks Hak Akses

C = create, R = read, U = update, D = delete, tanda `-` = tidak ada akses.

| Fitur | Guest | Role 2 (Pelanggan) | Role 1 (Admin) |
|---|---|---|---|
| Registrasi dan login | C | - | - |
| M1 Jenis Lapangan | - | - | C R U D |
| M2 Lapangan | R (yang aktif) | R (yang aktif) | C R U D |
| M3 Alat | - | - | C R U D |
| T1 Pemesanan (keranjang, checkout, bukti) | - | C R (miliknya) U (batal) | R (semua) |
| T2 Verifikasi pembayaran | - | R (status pesanannya) | R U (setujui / tolak) |
| T3 Pesanan walk-in | - | - | C R |
| T4 Penjualan alat | - | - | C R |
| T5 Restock | - | - | C R |
| Laporan rekap | - | - | R |
| Dashboard | - | R (akun sendiri) | R |

Pembatasan akses dilakukan di sisi server dengan middleware `auth`, `guest`, dan `role:admin` / `role:pelanggan`.
Guest yang membuka halaman terlindungi dialihkan ke login, sedangkan role yang salah mendapat **403**.

## 6. Data Master dan Transaksi

| Kode | Nama | Keterangan |
|---|---|---|
| M1 | Jenis Lapangan | CRUD, pencarian, pagination; relasi `hasMany` ke Lapangan; hapus dicegah bila dipakai |
| M2 | Lapangan | CRUD dengan foto; relasi `belongsTo` Jenis; hapus dicegah bila punya riwayat pesanan |
| M3 | Alat | CRUD; stok hanya berubah lewat transaksi; hapus dicegah bila punya riwayat |
| T1 | Pemesanan | Header `pesanan` + `detail_pesanan`, disimpan dengan `DB::transaction()` |
| T2 | Verifikasi pembayaran | Alur status dua role: pelanggan mengunggah bukti, admin menyetujui atau menolak |
| T3 | Pesanan walk-in | Admin membuat pesanan langsung, bayar tunai |
| T4 | Penjualan alat | Header-detail dengan `DB::transaction()` dan `lockForUpdate()`; **stok berkurang** |
| T5 | Restock | **Stok bertambah** |
| - | Laporan | Query Builder: join, `groupBy`, `SUM`, `COUNT` |

## 7. Ketentuan Teknis

- Struktur database dibuat lewat migration dengan primary key, foreign key, dan constraint CHECK.
- Anti double booking: unique index parsial `uq_jadwal_aktif` pada `(id_lapangan, tanggal_main, jam_mulai)` untuk sesi aktif.
- `$fillable` didefinisikan pada setiap model; kata sandi di-hash (cast `hashed`).
- Semua form memakai `@csrf`; input divalidasi di server (Form Request atau `validate()`).
- Tampilan memakai layout Blade (`layouts/admin`, `layouts/pelanggan`).

## 8. Instalasi

```bash
git clone <url-repo> padelcourt
cd padelcourt
composer install
cp .env.example .env
php artisan key:generate
```

Buat database PostgreSQL kosong, lalu isi pada `.env`:

```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=nama_database
DB_USERNAME=postgres
DB_PASSWORD=isi_password
APP_TIMEZONE=Asia/Jakarta
CACHE_STORE=file
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
```

```bash
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Agar pembatalan otomatis berjalan, buka terminal kedua: `php artisan schedule:work`.

## 9. Akun Seeder

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | admin@padelcourt.com | Adm1n!Court26 |
| Pelanggan | budi.santoso@gmail.com | BudiMain#2610 |
| Pelanggan | citra.lestari@gmail.com | Citra*Padel07 |

## 10. Pengujian Otomatis

Pengujian memakai database PostgreSQL **terpisah** karena `RefreshDatabase` menghapus seluruh tabel.

1. Buat database kosong bernama `padelcourt_test`.
2. Pada `phpunit.xml`, atur:
   ```xml
   <env name="DB_CONNECTION" value="pgsql"/>
   <env name="DB_DATABASE" value="padelcourt_test"/>
   ```
3. Jalankan: `php artisan test`

Cakupan: RBAC (Guest, 403, 302), registrasi, alur pemesanan sampai verifikasi, anti double booking,
pembatalan otomatis, serta penjualan dan restock alat.

## 11. Alur Git

Satu anggota satu branch (`fitur/...`), digabung ke `master` lewat pull request.
