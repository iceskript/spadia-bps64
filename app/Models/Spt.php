<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Spt extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'spt';

    protected $fillable = [
        'no_spt',
        'tahun',
        'kegiatan_id',
        'kategori_dinas',
        'tujuan_1',
        'tujuan_2',
        'tujuan_dalam_daerah',
        'dari_tanggal',
        'sampai_tanggal',
        'lama',
        'status_spt',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'dari_tanggal' => 'date',
            'sampai_tanggal' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class, 'kegiatan_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function sptPegawai(): HasMany
    {
        return $this->hasMany(SptPegawai::class, 'spt_id');
    }

    public function sptPejabat(): HasMany
    {
        return $this->hasMany(SptPejabat::class, 'spt_id');
    }

    public function sptApprovals(): HasMany
    {
        return $this->hasMany(SptApproval::class, 'spt_id');
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'spt_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function scopeByTahun(Builder $query, int $tahun): Builder
    {
        return $query->where('tahun', $tahun);
    }

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status_spt', $status);
    }
}
