<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TarifTransport extends Model
{
    use HasFactory;

    protected $table = 'tarif_transport';

    protected $fillable = ['jenis', 'rute', 'tarif', 'keterangan'];

    protected function casts(): array
    {
        return ['tarif' => 'decimal:2'];
    }
}
