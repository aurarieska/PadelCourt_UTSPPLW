<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Restock extends Model
{
    protected $table = 'restock';
    protected $primaryKey = 'id_restock';
    public $timestamps = false;

    protected $fillable = ['id_alat', 'id_admin', 'jumlah', 'tanggal_restock', 'catatan'];

    protected function casts(): array
    {
        return ['tanggal_restock' => 'datetime'];
    }

    public function alat(): BelongsTo
    {
        return $this->belongsTo(Alat::class, 'id_alat', 'id_alat');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_admin', 'id_pengguna');
    }
}
