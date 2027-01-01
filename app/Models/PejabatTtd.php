<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PejabatTtd extends Model
{
    use HasFactory;

    protected $table = 'pejabat_ttd';

    protected $fillable = ['pegawai_id', 'sebagai', 'dari_tanggal', 'sampai_tanggal', 'ket'];

    protected function casts(): array
    {
        return [
            'dari_tanggal' => 'date',
            'sampai_tanggal' => 'date',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function scopeAktif(Builder $query, $tanggal): Builder
    {
        return $query->whereDate('dari_tanggal', '<=', $tanggal)
            ->whereDate('sampai_tanggal', '>=', $tanggal);
    }

    public function scopeBySebagai(Builder $query, string $sebagai): Builder
    {
        return $query->where('sebagai', $sebagai);
    }
}
