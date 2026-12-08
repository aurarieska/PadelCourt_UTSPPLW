<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pesanan extends Model
{
    public const STATUS_MENUNGGU_PEMBAYARAN = 'menunggu pembayaran';
    // ===== Midtrans =====
    public const STATUS_MENUNGGU_VERIFIKASI = 'menunggu verifikasi';
    public const STATUS_TERVERIFIKASI = 'terverifikasi'; // artinya LUNAS
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_BATAL = 'batal';

    protected $table = 'pesanan';
    protected $primaryKey = 'id_pesanan';
    public $timestamps = false;

    protected $fillable = [
        'kode_pesanan',
        'id_pengguna',
        'nama_pemesan',
        'no_telepon_pemesan',
        'jenis_pesanan',
        'tanggal_pesan',
        'batas_bayar',
        'total_harga',
        'status_pesanan',
        'alasan_batal',
        'catatan_batal',
        // ===== Midtrans =====
        'snap_token',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pesan' => 'datetime',
            'batas_bayar' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function transaksi(): HasOne
    {
        return $this->hasOne(Transaksi::class, 'id_pesanan', 'id_pesanan');
    }

    public function ulasan(): HasOne
    {
        return $this->hasOne(Ulasan::class, 'id_pesanan', 'id_pesanan');
    }

    // Waktu berakhirnya sesi paling akhir
    public function waktuSelesaiBermain(): ?Carbon
    {
        return $this->detail
            ->map(fn($d) => Carbon::parse($d->tanggal_main . ' ' . $d->jam_mulai)->addHour())
            ->max();
    }

    public function sudahBerakhir(): bool
    {
        $akhir = $this->waktuSelesaiBermain();

        return $akhir !== null && now()->greaterThanOrEqualTo($akhir);
    }
    
    public function reschedule(): HasMany
    {
        return $this->hasMany(Reschedule::class, 'id_pesanan', 'id_pesanan');
    }

    // C8: selama ada permintaan menunggu, pesanan tidak boleh ditandai selesai
    public function punyaRescheduleMenunggu(): bool
    {
        return $this->reschedule()->where('status', Reschedule::STATUS_MENUNGGU)->exists();
    }

    // C4: kuota habis bila sudah ada permintaan menunggu/disetujui (yang ditolak tidak dihitung)
    public function kuotaRescheduleHabis(): bool
    {
        return $this->reschedule()->whereIn('status', Reschedule::STATUS_KUOTA)->exists();
    }

    /**
     * Alasan pesanan TIDAK bisa di-reschedule, atau null bila boleh.
     * Aturan H-1 (C3) dicek per sesi yang dipilih di controller.
     */
    public function alasanTidakBisaReschedule(): ?string
    {
        if ($this->jenis_pesanan !== 'daring') {
            return 'Reschedule hanya untuk pesanan daring.';
        }
        if ($this->status_pesanan !== self::STATUS_TERVERIFIKASI) {
            return 'Reschedule hanya bisa diajukan untuk pesanan yang sudah dibayar (lunas) dan belum selesai.';
        }
        if ($this->kuotaRescheduleHabis()) {
            return 'Pesanan ini sudah pernah mengajukan reschedule. Kuota reschedule hanya 1 kali per pesanan.';
        }

        $adaSesiH1 = $this->detail()->where('aktif', true)
            ->where('tanggal_main', '>', today()->toDateString())
            ->exists();
        if (! $adaSesiH1) {
            return 'Reschedule paling lambat diajukan H-1 (sehari sebelum tanggal main).';
        }

        return null;
    }

    /**
     * Alasan pesanan TIDAK bisa diberi rating, atau null bila boleh.
     * Syarat: pesanan daring, sudah ditandai selesai oleh admin, dan belum pernah diulas.
     * Kepemilikan pesanan dicek di controller.
     */
    public function alasanTidakBisaDiulas(): ?string
    {
        if ($this->jenis_pesanan !== 'daring') {
            return 'Rating hanya bisa diberikan untuk pesanan daring.';
        }
        if ($this->status_pesanan !== self::STATUS_SELESAI) {
            return 'Rating hanya bisa diberikan setelah pesanan ditandai selesai oleh admin.';
        }

        $sudahDiulas = $this->relationLoaded('ulasan')
            ? $this->ulasan !== null
            : $this->ulasan()->exists();
        if ($sudahDiulas) {
            return 'Pesanan ini sudah pernah diberi rating. Satu pesanan hanya boleh punya satu ulasan.';
        }

        return null;
    }

    public function bisaDiulas(): bool
    {
        return $this->alasanTidakBisaDiulas() === null;
    }
}
