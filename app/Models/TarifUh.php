<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TarifUh extends Model
{
    use HasFactory;

    protected $table = 'tarif_uh';

    protected $fillable = ['golongan', 'dalam_daerah', 'luar_daerah', 'tujuan_1', 'tujuan_2', 'keterangan'];

    protected function casts(): array
    {
        return [
            'dalam_daerah' => 'decimal:2',
            'luar_daerah' => 'decimal:2',
            'tujuan_1' => 'decimal:2',
            'tujuan_2' => 'decimal:2',
        ];
    }
}
