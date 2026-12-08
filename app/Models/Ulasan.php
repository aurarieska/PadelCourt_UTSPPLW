<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Ulasan extends Model
{
    public const RATING_MIN = 1;
    public const RATING_MAKS = 5;
    public const TEKS_MAKS = 100;
    public const BALASAN_MAKS = 500;
    public const FOTO_MAKS_KB = 2048; // 2 MB

    // Semua foto ulasan ada di satu tempat: storage/app/public/ulasan
    public const FOLDER_FOTO = 'ulasan';

    protected $table = 'ulasan';
    protected $primaryKey = 'id_ulasan';
    public $timestamps = false;

    protected $fillable = [
        'id_pesanan',
        'id_pengguna',
        'rating',
        'teks',
        'foto',
        'balasan',
        'dibalas_pada',
        'dibuat_pada',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'dibalas_pada' => 'datetime',
            'dibuat_pada' => 'datetime',
        ];
    }

    /**
     * Pemakaian di view: $ulasan->foto_url
     * Kolom foto hanya berisi nama file, contoh "abc123.jpg"
     * -> berkas : storage/app/public/ulasan/abc123.jpg
     * -> URL    : /storage/ulasan/abc123.jpg (butuh `php artisan storage:link`)
     * Bila berkasnya tidak ada, hasilnya null supaya tidak tampil gambar rusak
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
            && ! str_contains($this->foto, '/')
            && Storage::disk('public')->exists(self::FOLDER_FOTO . '/' . $this->foto);
    }

    public function sudahDibalas(): bool
    {
        return $this->balasan !== null && $this->balasan !== '';
    }

    public function scopeBelumDibalas(Builder $query): Builder
    {
        return $query->whereNull('balasan');
    }

    public function scopeSudahDibalas(Builder $query): Builder
    {
        return $query->whereNotNull('balasan');
    }

    // Nama lapangan unik dari semua sesi pesanan, contoh "Lapangan 1, Lapangan 2"
    public function namaLapangan(): string
    {
        $nama = $this->pesanan?->detail
            ->map(fn($d) => $d->lapangan?->nama_lapangan)
            ->filter()
            ->unique()
            ->implode(', ');

        return $nama !== null && $nama !== '' ? $nama : '-';
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }
}
