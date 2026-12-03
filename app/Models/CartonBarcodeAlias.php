<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartonBarcodeAlias extends Model
{
    protected $fillable = ['carton_id', 'barcode_value'];

    public function carton(): BelongsTo
    {
        return $this->belongsTo(Carton::class);
    }
}
