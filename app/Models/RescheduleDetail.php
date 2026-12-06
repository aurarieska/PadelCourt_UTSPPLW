<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RescheduleDetail extends Model
{
    protected $table = 'reschedule_detail';
    protected $primaryKey = 'id_reschedule_detail';
    public $timestamps = false;

    protected $fillable = [
        'id_reschedule',
        'id_detail_pesanan',
        'id_lapangan',
        'tanggal_lama',
        'jam_lama',
        'tanggal_baru',
        'jam_baru',
    ];

    public function reschedule(): BelongsTo
    {
        return $this->belongsTo(Reschedule::class, 'id_reschedule', 'id_reschedule');
    }

    public function detailPesanan(): BelongsTo
    {
        return $this->belongsTo(DetailPesanan::class, 'id_detail_pesanan', 'id_detail_pesanan');
    }

    public function lapangan(): BelongsTo
    {
        return $this->belongsTo(Lapangan::class, 'id_lapangan', 'id_lapangan');
    }

    // Contoh: "Sen, 08 Des 2026 · 10:00 - 11:00"
    public function labelLama(): string
    {
        return self::label($this->tanggal_lama, $this->jam_lama);
    }

    public function labelBaru(): string
    {
        return self::label($this->tanggal_baru, $this->jam_baru);
    }

    public static function label(string $tanggal, string $jam): string
    {
        $mulai = Carbon::parse($tanggal . ' ' . $jam);

        return $mulai->translatedFormat('D, d M Y') . ' · ' . $mulai->format('H:i') . ' - ' . $mulai->copy()->addHour()->format('H:i');
    }
}
