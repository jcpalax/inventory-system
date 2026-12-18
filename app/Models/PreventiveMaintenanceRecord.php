<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreventiveMaintenanceRecord extends Model
{
    protected $fillable = [
        'equipment_id',
        'equipment_type',
        'mr_to',
        'position',
        'checklist',
        'diagnosis',
        'action_recommendation',
        'equipment_status',
        'date_conducted',
        'is_under_warranty',
        'warranty_expiry',
    ];

    protected function casts(): array
    {
        return [
            'checklist' => 'array',
            'date_conducted' => 'date',
            'is_under_warranty' => 'boolean',
            'warranty_expiry' => 'date',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }
}
