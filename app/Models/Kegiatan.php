<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kegiatan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kegiatan';

    protected $fillable = ['kode', 'nama', 'tahun', 'bagian_id', 'pagu', 'keterangan'];

    protected function casts(): array
    {
        return ['pagu' => 'decimal:2'];
    }

    public function bagian(): BelongsTo
    {
        return $this->belongsTo(Bagian::class, 'bagian_id');
    }

    public function anggaran(): HasMany
    {
        return $this->hasMany(Anggaran::class, 'kegiatan_id');
    }

    public function spt(): HasMany
    {
        return $this->hasMany(Spt::class, 'kegiatan_id');
    }
}
