<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartonEvent extends Model
{
    protected $fillable = [
        'carton_id', 'stage_id', 'user_id', 'shipment_batch_id',
        'event_type', 'event_status', 'event_time', 'notes',
    ];

    protected function casts(): array
    {
        return ['event_time' => 'datetime'];
    }

    public function carton(): BelongsTo
    {
        return $this->belongsTo(Carton::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(ProcessStage::class, 'stage_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shipmentBatch(): BelongsTo
    {
        return $this->belongsTo(ShipmentBatch::class);
    }
}
