<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eligibility_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carton_id')->nullable()->constrained()->nullOnDelete();
            $table->string('barcode_value', 120)->index();
            $table->string('result', 20)->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('checked_at')->useCurrent();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['result', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eligibility_checks');
    }
};
