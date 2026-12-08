<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaksi extends Model
{
    // =====Midtrans =====
    public const METODE_MIDTRANS = 'midtrans';

    protected $table = 'transaksi';
    protected $primaryKey = 'id_transaksi';
    public $timestamps = false;

    protected $fillable = [
        'id_pesanan', 'id_admin', 'tanggal_bayar', 'metode_pembayaran',
        'jumlah_bayar', 'bukti_bayar', 'tanggal_verifikasi',
        'id_transaksi_midtrans', 'tipe_pembayaran', 'status_midtrans', 'respons_midtrans',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_bayar' => 'datetime',
            'tanggal_verifikasi' => 'datetime',
            'respons_midtrans' => 'array',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_admin', 'id_pengguna');
    }

    // =====Midtrans =====
    // Label metode untuk tampilan, contoh: "Midtrans (QRIS)", "Tunai"
    public function labelMetode(): string
    {
        return match ($this->metode_pembayaran) {
            self::METODE_MIDTRANS => 'Midtrans' . ($this->tipe_pembayaran
                ? ' (' . strtoupper(str_replace('_', ' ', $this->tipe_pembayaran)) . ')'
                : ''),
            'QRIS' => 'QRIS',
            default => 'Tunai',
        };
    }
}
