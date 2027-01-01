<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Anggaran extends Model
{
    use HasFactory;

    protected $table = 'anggaran';

    protected $fillable = [
        'tahun', 'version_type', 'kegiatan_id', 'kode_pok', 'pagu', 'realisasi', 'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'pagu' => 'decimal:2',
            'realisasi' => 'decimal:2',
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class, 'kegiatan_id');
    }
}
