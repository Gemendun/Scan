<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Carton extends Model
{
    protected $fillable = [
        'barcode_value', 'product_code', 'order_no', 'buyer', 'manufacturing_order',
        'style_code', 'color_batch', 'po_no', 'current_location', 'carton_qty',
        'piece_qty', 'source_type', 'current_stage_id', 'registered_at',
    ];

    protected function casts(): array
    {
        return ['registered_at' => 'datetime'];
    }

    public function currentStage(): BelongsTo
    {
        return $this->belongsTo(ProcessStage::class, 'current_stage_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CartonEvent::class)->latest('event_time');
    }

    public function eligibilityChecks(): HasMany
    {
        return $this->hasMany(EligibilityCheck::class)->latest('checked_at');
    }

    public function barcodeAliases(): HasMany
    {
        return $this->hasMany(CartonBarcodeAlias::class);
    }

    public function shipments(): BelongsToMany
    {
        return $this->belongsToMany(ShipmentBatch::class, 'shipment_batch_cartons')
            ->withPivot('confirmed_out_at')
            ->withTimestamps();
    }
}
