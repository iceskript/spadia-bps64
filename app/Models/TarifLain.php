<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TarifLain extends Model
{
    use HasFactory;

    protected $table = 'tarif_lain';

    protected $fillable = ['jenis', 'golongan', 'tarif', 'keterangan'];

    protected function casts(): array
    {
        return ['tarif' => 'decimal:2'];
    }
}
