<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SptPejabat extends Model
{
    use HasFactory;

    protected $table = 'spt_pejabat';

    protected $fillable = [
        'spt_id',
        'pejabat_ttd_id',
        'sebagai',
        'urutan',
    ];

    public function spt(): BelongsTo
    {
        return $this->belongsTo(Spt::class, 'spt_id');
    }

    public function pejabatTtd(): BelongsTo
    {
        return $this->belongsTo(PejabatTtd::class, 'pejabat_ttd_id');
    }
}
