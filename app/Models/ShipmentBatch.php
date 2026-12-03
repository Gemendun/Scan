<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShipmentBatch extends Model
{
    protected $fillable = [
        'shipment_no', 'reference_no', 'truck_or_container', 'status',
        'created_by', 'confirmed_by', 'dispatched_at',
    ];

    protected function casts(): array
    {
        return ['dispatched_at' => 'datetime'];
    }

    public function cartons(): BelongsToMany
    {
        return $this->belongsToMany(Carton::class, 'shipment_batch_cartons')
            ->withPivot('confirmed_out_at')
            ->withTimestamps();
    }

    public function events(): HasMany
    {
        return $this->hasMany(CartonEvent::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
