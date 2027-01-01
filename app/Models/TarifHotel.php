<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TarifHotel extends Model
{
    use HasFactory;

    protected $table = 'tarif_hotel';

    protected $fillable = [
        'provinsi', 'walkot_kdprd', 'eselon_2', 'eselon_3', 'eselon_4', 'gol_4', 'gol_3', 'gol_2_1', 'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'walkot_kdprd' => 'decimal:2',
            'eselon_2' => 'decimal:2',
            'eselon_3' => 'decimal:2',
            'eselon_4' => 'decimal:2',
            'gol_4' => 'decimal:2',
            'gol_3' => 'decimal:2',
            'gol_2_1' => 'decimal:2',
        ];
    }
}
