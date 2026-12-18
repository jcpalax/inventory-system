<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    protected $fillable = [
        'property_no',
        'property_number',
        'equipment_name',
        'category',
        'brand',
        'model',
        'serial_no',
        'ink_cartridge_no',
        'assigned_to',
        'division',
        'current_user',
        'office',
        'status',
        'date_acquired',
        'remarks',
        'date_issued_to_bwc',
        'recommendation',
        'action_taken',
        'operating_system',
        'ram',
        'processor',
        'system_type',
        'storage_capacity',
        'wireless_lan_mac_address',
        'antivirus_installed',
        'ms_office_version',
        'ms_office_licensed',
        'software_inventory_pm_done',
        'software_inventory_pm_date',
    ];

    protected function casts(): array
    {
        return [
            'date_acquired' => 'date',
            'date_issued_to_bwc' => 'date',
            'software_inventory_pm_date' => 'date',
            'antivirus_installed' => 'boolean',
            'ms_office_licensed' => 'boolean',
            'software_inventory_pm_done' => 'boolean',
        ];
    }

    public function recordUpdateHistory(): EquipmentUpdateHistory
    {
        $previousData = [];
        foreach ($this->getFillable() as $attribute) {
            $previousData[$attribute] = $this->getRawOriginal($attribute);
        }

        return EquipmentUpdateHistory::create([
            'equipment_id' => $this->getKey(),
            'previous_data' => $previousData,
        ]);
    }

    public function preventiveMaintenanceRecords(): HasMany
    {
        return $this->hasMany(PreventiveMaintenanceRecord::class);
    }
}
