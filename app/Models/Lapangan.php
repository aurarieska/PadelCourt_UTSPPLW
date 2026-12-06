<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Lapangan extends Model
{
    protected $table = 'lapangan';
    protected $primaryKey = 'id_lapangan';
    public $timestamps = false;

    protected $fillable = [
        'nama_lapangan',
        'id_jenis',
        'harga_per_sesi',
        'deskripsi',
        'foto',
        'status_lapangan',
    ];

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_lapangan', 'aktif');
    }

    // ===== Foto lapangan =====
    // Semua foto (upload admin maupun dari seeder) ada di satu tempat: storage/app/public/lapangan
    public const FOLDER_FOTO = 'lapangan';

    /**
     * Pemakaian di view: $lapangan->foto_url
     * Kolom foto hanya berisi nama file, contoh "abc123.jpg"
     * -> berkas : storage/app/public/lapangan/abc123.jpg
     * -> URL    : /storage/lapangan/abc123.jpg (butuh `php artisan storage:link`)
     * Bila berkasnya tidak ada, hasilnya null supaya tampil "Belum ada foto", bukan gambar rusak
     */
    protected function fotoUrl(): Attribute
    {
        return Attribute::get(fn() => $this->fotoAda()
            ? asset('storage/' . self::FOLDER_FOTO . '/' . $this->foto)
            : null);
    }

    public function fotoAda(): bool
    {
        return $this->foto
            && ! str_contains($this->foto, '/') // data lama "images/lapangan/..." dianggap tidak ada
            && Storage::disk('public')->exists(self::FOLDER_FOTO . '/' . $this->foto);
    }

    // Kompatibilitas dengan view lama
    protected function jenisLapangan(): Attribute
    {
        return Attribute::get(fn() => $this->jenis ? strtolower($this->jenis->nama_jenis) : null);
    }

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisLapangan::class, 'id_jenis', 'id_jenis');
    }

    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'id_lapangan', 'id_lapangan');
    }

    public function keranjang(): HasMany
    {
        return $this->hasMany(Keranjang::class, 'id_lapangan', 'id_lapangan');
    }
}
