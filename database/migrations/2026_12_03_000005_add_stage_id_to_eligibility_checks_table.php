<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eligibility_checks', function (Blueprint $table) {
            $table->foreignId('stage_id')
                ->nullable()
                ->after('carton_id')
                ->constrained('process_stages')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('eligibility_checks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stage_id');
        });
    }
};
