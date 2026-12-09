# PadelCourt - Sistem Reservasi Lapangan Padel

PadelCourt adalah aplikasi web untuk memesan lapangan padel di satu tempat dengan sesi 1 jam. Pelanggan melihat katalog lapangan, memilih sesi, lalu membayar otomatis lewat **Midtrans Snap (Sandbox)**. Pelanggan yang datang langsung dilayani admin lewat pesanan walk-in. Pelanggan dapat memindahkan jadwal (reschedule) dan memberi rating serta ulasan setelah bermain. Admin juga mengelola alat (penjualan, restock, kartu stok) dan melihat laporan rekap.

Dibuat dengan Laravel dan PostgreSQL untuk tugas UAS mata kuliah Pengembangan Perangkat Lunak Web (Framework).
Dosen pengampu: Faried Effendy, S.Si., M.Kom.

## 1. Anggota dan Pembagian Peran

| Nama | NIM | Peran | Master | Transaksi | Bagian yang dikerjakan |
|---|---|---|---|---|---|
| Aura Rieska Maharani | 434241051 | Repository, autentikasi, RBAC, pembayaran | M1 Jenis Lapangan | T3 Pembayaran daring (Midtrans), T4 Reschedule | Pengelolaan repository dan branch, registrasi dan login, tabel `roles` dan middleware `CekRole`, seeder akun, integrasi Midtrans Snap (token, webhook, Status API), scheduler pembatalan otomatis, alur reschedule |
| Rifdatus Shidqiyya | 434251080 | Tampilan dan alur pemesanan | M2 Lapangan | T1 Pesanan walk-in, T2 Pesanan daring (checkout) | Layout Blade pelanggan dan Guest, katalog publik, dashboard setiap role, M2 Lapangan dengan unggah foto, keranjang, checkout, jadwal harian, pesanan walk-in |
| Caryn Sombo Datu Kalambe' Saranga' | 434251093 | Pengujian, laporan, dokumentasi | M3 Alat | T5 Ulasan, T6 Kelola Stok | Pengujian otomatis, laporan Query Builder, README dan ERD, Docker, rating dan ulasan, penjualan alat, restock, dan kartu stok |

## 2. Teknologi

| Komponen | Teknologi |
|---|---|
| Bahasa dan framework | PHP 8.3, Laravel 13 |
| Database | PostgreSQL |
| Tampilan | Blade dan Tailwind CSS (CDN) |
| Payment gateway | Midtrans Snap, mode Sandbox (`midtrans/midtrans-php` 2.6) |
| Pengujian | PHPUnit (`php artisan test`) |
| Container | Docker dan Docker Compose |

## 3. Ringkasan Fitur

- **Guest**: melihat katalog lapangan (dengan foto) dan ketersediaan sesi, registrasi, login.
- **Pelanggan**: memilih sesi ke keranjang, checkout, membayar lewat Midtrans, mengecek status pembayaran, membatalkan pesanan yang belum dibayar, mengajukan reschedule, memberi rating dan ulasan, mengelola profil.
- **Admin**: mengelola data master (Jenis Lapangan, Lapangan, Alat), melihat jadwal harian dan semua pesanan, menandai pesanan selesai, membuat pesanan walk-in, memproses reschedule, membalas ulasan, mencatat penjualan alat dan restock, serta melihat laporan.
- **Otomatis**: pesanan daring yang tidak dibayar dalam 30 menit dibatalkan oleh scheduler dan jadwalnya dibuka kembali. Status pembayaran diperbarui dari notifikasi Midtrans (webhook).

## 4. ERD

```mermaid
erDiagram
    roles ||--o{ pengguna : "dimiliki"
    pengguna ||--o{ keranjang : "memiliki"
    pengguna ||--o{ pesanan : "membuat"
    pengguna ||--o{ transaksi : "mencatat (admin)"
    pengguna ||--o{ penjualan : "mencatat (admin)"
    pengguna ||--o{ restock : "mencatat (admin)"
    pengguna ||--o{ reschedule : "mengajukan / memproses"
    pengguna ||--o{ ulasan : "menulis"
    jenis_lapangan ||--o{ lapangan : "mengelompokkan"
    lapangan ||--o{ keranjang : "dipilih"
    lapangan ||--o{ detail_pesanan : "dipesan"
    pesanan ||--|{ detail_pesanan : "berisi"
    pesanan ||--o| transaksi : "dibayar"
    pesanan ||--o{ reschedule : "dipindah"
    pesanan ||--o| ulasan : "dinilai"
    pesanan ||--o{ penjualan : "terkait (opsional)"
    reschedule ||--|{ reschedule_detail : "berisi"
    detail_pesanan ||--o{ reschedule_detail : "dipindah"
    penjualan ||--|{ detail_penjualan : "berisi"
    alat ||--o{ detail_penjualan : "dijual"
    alat ||--o{ restock : "ditambah"

    roles {
        int id_role PK
        string nama_role
    }
    pengguna {
        int id_pengguna PK
        string nama_pengguna
        string email
        string password
        string no_telepon
        int id_role FK
    }
    jenis_lapangan {
        int id_jenis PK
        string nama_jenis
        text keterangan
    }
    lapangan {
        int id_lapangan PK
        string nama_lapangan
        int id_jenis FK
        int harga_per_sesi
        text deskripsi
        string foto
        string status_lapangan
    }
    alat {
        int id_alat PK
        string nama_alat
        int harga
        int stok
    }
    keranjang {
        int id_keranjang PK
        int id_pengguna FK
        int id_lapangan FK
        date tanggal_main
        time jam_mulai
        int harga_satuan
    }
    pesanan {
        int id_pesanan PK
        string kode_pesanan
        int id_pengguna FK
        string nama_pemesan
        string jenis_pesanan
        timestamp batas_bayar
        int total_harga
        string status_pesanan
        string snap_token
    }
    detail_pesanan {
        int id_detail_pesanan PK
        int id_pesanan FK
        int id_lapangan FK
        date tanggal_main
        time jam_mulai
        int harga_satuan
        bool aktif
    }
    transaksi {
        int id_transaksi PK
        int id_pesanan FK
        int id_admin FK
        string metode_pembayaran
        int jumlah_bayar
        string id_transaksi_midtrans
        string status_midtrans
        jsonb respons_midtrans
    }
    reschedule {
        int id_reschedule PK
        int id_pesanan FK
        int id_pengguna FK
        text alasan
        string status
        text alasan_tolak
        int id_admin FK
    }
    reschedule_detail {
        int id_reschedule_detail PK
        int id_reschedule FK
        int id_detail_pesanan FK
        date tanggal_lama
        time jam_lama
        date tanggal_baru
        time jam_baru
    }
    ulasan {
        int id_ulasan PK
        int id_pesanan FK
        int id_pengguna FK
        int rating
        string teks
        string foto
        text balasan
    }
    penjualan {
        int id_penjualan PK
        int id_pesanan FK
        int id_admin FK
        timestamp tanggal_jual
        int total_harga
    }
    detail_penjualan {
        int id_detail_penjualan PK
        int id_penjualan FK
        int id_alat FK
        int jumlah
        int harga_satuan
    }
    restock {
        int id_restock PK
        int id_alat FK
        int id_admin FK
        int jumlah
        timestamp tanggal_restock
    }
```

## 5. Matriks Hak Akses

C = create, R = read, U = update, D = delete, `-` = tidak ada akses.

| Fitur | Guest | Pelanggan | Admin |
|---|---|---|---|
| Registrasi dan login | C | - | - |
| M1 Jenis Lapangan | - | - | C R U D |
| M2 Lapangan | R (yang aktif) | R (yang aktif) | C R U D |
| M3 Alat | - | - | C R U D |
| T1 Pesanan walk-in | - | - | C R |
| T2 Pesanan daring (checkout) | - | C R (miliknya) U (batal) | R (semua), U (tandai selesai) |
| T3 Pembayaran daring (Midtrans) | - | C R (miliknya) | R |
| T4 Reschedule | - | C R (miliknya) | R U (setujui / tolak) |
| T5 Rating dan ulasan | - | C R (miliknya) | R U (balas) |
| T6 Kelola stok (penjualan alat dan restock) | - | - | C R |
| Jadwal harian | - | - | R |
| Laporan rekap | - | - | R |
| Dashboard dan profil | - | R U (akun sendiri) | R U (akun sendiri) |

Pembatasan akses dilakukan di sisi server dengan middleware `auth`, `guest`, dan `role:admin` / `role:pelanggan`. Guest yang membuka halaman terlindungi dialihkan ke login, sedangkan role yang salah mendapat **403**.

## 6. Data Master dan Transaksi

| Kode | Nama | Pelaksana | Keterangan |
|---|---|---|---|
| M1 | Jenis Lapangan | Aura | CRUD, pencarian, pagination. Relasi `hasMany` ke Lapangan. Hapus dicegah bila masih dipakai |
| M2 | Lapangan | Rifda | CRUD dengan unggah foto. Relasi `belongsTo` Jenis. Hapus dicegah bila punya riwayat pesanan |
| M3 | Alat | Karin | CRUD. Stok hanya berubah lewat transaksi. Hapus dicegah bila punya riwayat |
| T1 | Pesanan walk-in | Rifda | Admin membuat pesanan langsung, langsung lunas, bayar tunai (atau QRIS di tempat). Disimpan dengan `DB::transaction()` |
| T2 | Pesanan daring (checkout) | Rifda | Keranjang menjadi header `pesanan` dan detail `detail_pesanan` dengan `DB::transaction()`, batas bayar 30 menit |
| T3 | Pembayaran daring (Midtrans) | Aura | Snap token, webhook ber-signature SHA-512, status diambil dari Status API, pembatalan otomatis oleh scheduler |
| T4 | Reschedule | Aura | Alur status dua role: pelanggan mengajukan, admin menyetujui atau menolak. Maksimal H-1, kuota 1 kali |
| T5 | Ulasan | Karin | Alur status dua role: pelanggan memberi rating (1 sampai 5), teks maksimal 100 karakter, foto opsional. Admin membalas |
| T6 | Kelola stok | Karin | Penjualan alat (header-detail, `DB::transaction()`, `lockForUpdate()`, **stok berkurang**), restock (**stok bertambah**), dan kartu stok |
| - | Laporan | Karin | Query Builder: join, `groupBy`, `SUM`, `COUNT` |

## 7. Ketentuan Teknis

- Struktur database dibuat lewat migration dengan primary key, foreign key, dan constraint CHECK.
- Anti double booking: indeks unik parsial `uq_jadwal_aktif` pada `(id_lapangan, tanggal_main, jam_mulai)` untuk sesi aktif.
- Kuota reschedule dijaga indeks unik parsial `uq_reschedule_kuota`.
- `$fillable` didefinisikan pada setiap model. Kata sandi di-hash (cast `hashed`).
- Semua form memakai `@csrf`. Input divalidasi di server (Form Request atau `validate()`). Hanya rute webhook Midtrans yang dikecualikan dari CSRF dan dijaga signature.
- Tampilan memakai layout Blade (`layouts/admin`, `layouts/pelanggan`).
- Zona waktu aplikasi `Asia/Jakarta`.

## 8. Instalasi dan Menjalankan Aplikasi

### 8.1 Prasyarat
PHP 8.3 (ekstensi `pdo_pgsql`, `gd`, `intl`, `zip`, `bcmath`), Composer, dan PostgreSQL. Node.js tidak diperlukan karena Tailwind dimuat lewat CDN.

### 8.2 Langkah instalasi lokal

```bash
git clone https://github.com/aurarieska/PadelCourt_UTSPPLW.git padelcourt
cd padelcourt
composer install
cp .env.example .env
php artisan key:generate
```

Buat database PostgreSQL kosong bernama `padelcourt`, lalu atur koneksi di `.env`:

```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=padelcourt
DB_USERNAME=postgres
DB_PASSWORD=isi_password
```

Isi kunci Midtrans Sandbox di `.env` (ambil dari dashboard Midtrans, menu Settings > Access Keys, lingkungan **Sandbox**):

```
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxx
```

Jalankan migration dan seeder, lalu server:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Aplikasi dapat dibuka di http://localhost:8000. Foto lapangan disimpan di `storage/app/public/lapangan`, sehingga perintah `storage:link` wajib dijalankan.

Agar pembatalan otomatis berjalan, buka terminal kedua:

```bash
php artisan schedule:work
```

### 8.3 Pembayaran Midtrans (Sandbox)
Setelah checkout, tekan **Bayar sekarang** pada detail pesanan untuk membuka Midtrans Snap. Gunakan data pembayaran uji dari dokumentasi Midtrans Sandbox. Status pesanan diperbarui lewat webhook di `/midtrans/notifikasi`. Pada komputer lokal webhook tidak dapat dijangkau Midtrans, jadi setelah membayar, tekan **Cek status pembayaran** pada halaman pesanan. Untuk menguji webhook, isi *Payment Notification URL* di dashboard Sandbox dengan alamat publik (misalnya dari ngrok) diikuti `/midtrans/notifikasi`.

### 8.4 Menjalankan dengan Docker

Siapkan `.env` (salin dari `.env.example` lalu isi `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY`, serta jalankan `php artisan key:generate --show` atau isi `APP_KEY` secara manual). Lalu:

```bash
docker compose up --build
```

Aplikasi dapat dibuka di http://localhost:8080. Container menjalankan migration dan seeder otomatis, dengan PostgreSQL 16 sebagai layanan `db`. Scheduler tidak berjalan otomatis di container. Untuk pembatalan otomatis, jalankan di terminal lain:

```bash
docker compose exec app php artisan schedule:work
```

## 9. Akun Seeder

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | admin@padelcourt.com | Adm1n!Court26 |
| Pelanggan | budi.santoso@gmail.com | BudiMain#2610 |
| Pelanggan | citra.lestari@gmail.com | Citra*Padel07 |

Seeder juga mengisi 4 jenis lapangan (Indoor, Outdoor, Panoramic, Semi-outdoor), 3 lapangan, dan 5 alat beserta stoknya.

## 10. Pengujian Otomatis

Buat database kosong bernama `padelcourt_test` terlebih dulu, lalu jalankan:

```bash
php artisan test
```

Hasil terakhir: **121 tes lulus (605 assertion)**, mencakup RBAC, registrasi, profil, pemesanan, pembayaran Midtrans, reschedule, ulasan, walk-in, alat dan stok, jadwal, serta foto lapangan. Tes Midtrans memakai kunci uji dan tidak memanggil Midtrans sungguhan.
