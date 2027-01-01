<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SptRealisasi extends Model
{
    use HasFactory;

    protected $table = 'spt_realisasi';

    protected $fillable = [
        'spt_pegawai_id',
        'real_tiket_pesawat',
        'real_uh',
        'real_uh_tujuan_1',
        'real_uh_tujuan_2',
        'real_diklat',
        'real_hotel_per_malam',
        'real_transport_darat',
        'real_transport_bandara',
        'real_total',
        'selisih_total',
        'alasan_melebihi_standar',
        'status_verifikasi',
        'verified_by',
        'verified_at',
        'catatan_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'real_tiket_pesawat' => 'decimal:2',
            'real_uh' => 'decimal:2',
            'real_uh_tujuan_1' => 'decimal:2',
            'real_uh_tujuan_2' => 'decimal:2',
            'real_diklat' => 'decimal:2',
            'real_hotel_per_malam' => 'decimal:2',
            'real_transport_darat' => 'decimal:2',
            'real_transport_bandara' => 'decimal:2',
            'real_total' => 'decimal:2',
            'selisih_total' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function sptPegawai(): BelongsTo
    {
        return $this->belongsTo(SptPegawai::class, 'spt_pegawai_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
