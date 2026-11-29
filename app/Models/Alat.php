<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alat extends Model
{
    protected $table = 'alat';
    protected $primaryKey = 'id_alat';
    public $timestamps = false;

    protected $fillable = ['nama_alat', 'harga', 'stok'];

    public function detailPenjualan(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'id_alat', 'id_alat');
    }

    public function restock(): HasMany
    {
        return $this->hasMany(Restock::class, 'id_alat', 'id_alat');
    }
}
