<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pegawai extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pegawai';

    protected $fillable = [
        'nip', 'nama', 'golongan', 'jabatan_id', 'bagian_id', 'eselon', 'email', 'no_hp', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    public function bagian(): BelongsTo
    {
        return $this->belongsTo(Bagian::class, 'bagian_id');
    }

    public function pejabatTtd(): HasMany
    {
        return $this->hasMany(PejabatTtd::class, 'pegawai_id');
    }

    public function sptPegawai(): HasMany
    {
        return $this->hasMany(SptPegawai::class, 'pegawai_id');
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'pegawai_id');
    }
}
