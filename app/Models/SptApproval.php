<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SptApproval extends Model
{
    use HasFactory;

    protected $table = 'spt_approval';

    protected $fillable = [
        'spt_id',
        'approver_id',
        'type',
        'status',
        'notes',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
        ];
    }

    public function spt(): BelongsTo
    {
        return $this->belongsTo(Spt::class, 'spt_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
