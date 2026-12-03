<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InspectionRecord extends Model
{
    protected $fillable = [
        'batch_ref', 'sample_carton_id', 'inspector_id', 'inspection_time',
        'result', 'sample_quantity', 'notes',
    ];

    protected function casts(): array
    {
        return ['inspection_time' => 'datetime'];
    }

    public function sampleCarton(): BelongsTo
    {
        return $this->belongsTo(Carton::class, 'sample_carton_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }
}
