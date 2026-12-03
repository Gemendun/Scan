<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carton_barcode_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carton_id')->constrained()->cascadeOnDelete();
            $table->string('barcode_value', 120)->index();
            $table->timestamps();
            $table->unique(['carton_id', 'barcode_value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carton_barcode_aliases');
    }
};
