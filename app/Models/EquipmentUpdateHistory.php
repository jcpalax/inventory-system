<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class EquipmentUpdateHistory extends Model
{
    protected $fillable = [
        'equipment_id',
        'previous_data',
        'undone_at',
    ];

    protected function casts(): array
    {
        return [
            'previous_data' => 'array',
            'undone_at' => 'datetime',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }
}
