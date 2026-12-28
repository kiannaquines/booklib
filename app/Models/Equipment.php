<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\HasInventory;

class Equipment extends Model
{
    use HasInventory;

    protected $table = 'equipments';

    protected $fillable = [
        'name',
        'image',
        'description',
        'status',
        'total_quantity',
        'max_slots',
        'reserved_today',
        'last_reset_date',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'last_reset_date' => 'date',
    ];

    public function reservations(): HasMany
    {
        return $this->hasMany(EquipmentReservation::class, 'equipment_id');
    }
}
