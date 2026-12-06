<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Permintaan reschedule (header)
class Reschedule extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK = 'ditolak';

    // Status yang menghabiskan kuota 1x per pesanan (C4)
    public const STATUS_KUOTA = [self::STATUS_MENUNGGU, self::STATUS_DISETUJUI];

    protected $table = 'reschedule';
    protected $primaryKey = 'id_reschedule';
    public $timestamps = false;

    protected $fillable = [
        'id_pesanan',
        'id_pengguna',
        'alasan',
        'status',
        'alasan_tolak',
        'id_admin',
        'tanggal_pengajuan',
        'tanggal_diproses',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'datetime',
            'tanggal_diproses' => 'datetime',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_admin', 'id_pengguna');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(RescheduleDetail::class, 'id_reschedule', 'id_reschedule');
    }
}
