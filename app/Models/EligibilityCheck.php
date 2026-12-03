<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EligibilityCheck extends Model
{
    protected $fillable = [
        'carton_id', 'stage_id', 'barcode_value', 'result', 'user_id', 'checked_at', 'notes',
    ];

    protected function casts(): array
    {
        return ['checked_at' => 'datetime'];
    }

    public function carton(): BelongsTo
    {
        return $this->belongsTo(Carton::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(ProcessStage::class, 'stage_id');
    }
}
