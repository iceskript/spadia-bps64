<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class SptPegawai extends Model
{
    use HasFactory;

    protected $table = 'spt_pegawai';

    protected $fillable = [
        'spt_id',
        'pegawai_id',
        'nomor_urut',
        'golongan',
        'jabatan',
        'acuan_tiket_pesawat',
        'acuan_uh',
        'acuan_uh_tujuan_1',
        'acuan_uh_tujuan_2',
        'acuan_diklat',
        'acuan_hotel_per_malam',
        'acuan_transport_darat',
        'acuan_transport_bandara',
        'acuan_total',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'acuan_tiket_pesawat' => 'decimal:2',
            'acuan_uh' => 'decimal:2',
            'acuan_uh_tujuan_1' => 'decimal:2',
            'acuan_uh_tujuan_2' => 'decimal:2',
            'acuan_diklat' => 'decimal:2',
            'acuan_hotel_per_malam' => 'decimal:2',
            'acuan_transport_darat' => 'decimal:2',
            'acuan_transport_bandara' => 'decimal:2',
            'acuan_total' => 'decimal:2',
        ];
    }

    public function spt(): BelongsTo
    {
        return $this->belongsTo(Spt::class, 'spt_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function realisasi(): HasOne
    {
        return $this->hasOne(SptRealisasi::class, 'spt_pegawai_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
