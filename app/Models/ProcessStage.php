<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProcessStage extends Model
{
    protected $fillable = ['code', 'name', 'sequence_no', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function cartons(): HasMany
    {
        return $this->hasMany(Carton::class, 'current_stage_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CartonEvent::class, 'stage_id');
    }
}
