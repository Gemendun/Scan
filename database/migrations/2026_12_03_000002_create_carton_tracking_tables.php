<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('process_stages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->unsignedSmallInteger('sequence_no')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cartons', function (Blueprint $table) {
            $table->id();
            $table->string('barcode_value', 120)->unique();
            $table->string('product_code')->nullable();
            $table->string('order_no')->nullable()->index();
            $table->string('buyer')->nullable()->index();
            $table->string('manufacturing_order')->nullable();
            $table->string('style_code')->nullable();
            $table->string('color_batch')->nullable();
            $table->string('po_no')->nullable()->index();
            $table->string('current_location')->nullable();
            $table->unsignedSmallInteger('carton_qty')->default(1);
            $table->unsignedInteger('piece_qty')->nullable();
            $table->string('source_type', 30)->default('manual');
            $table->foreignId('current_stage_id')->nullable()->constrained('process_stages')->nullOnDelete();
            $table->timestamp('registered_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('warehouse_observations', function (Blueprint $table) {
            $table->id();
            $table->string('source_sheet', 80);
            $table->string('observation_type', 30)->default('inventory');
            $table->unsignedInteger('source_row')->nullable();
            $table->date('observed_on')->nullable();
            $table->string('buyer')->nullable();
            $table->string('manufacturing_order')->nullable();
            $table->string('style_code')->nullable();
            $table->string('color_batch')->nullable();
            $table->string('po_no')->nullable()->index();
            $table->string('related_po_no')->nullable();
            $table->unsignedInteger('qty_in_pcs')->nullable();
            $table->unsignedInteger('qty_out_pcs')->nullable();
            $table->unsignedInteger('qty_ready_pcs')->nullable();
            $table->unsignedInteger('qty_shipped_pcs')->nullable();
            $table->unsignedInteger('cartons_in')->nullable();
            $table->unsignedInteger('cartons_out')->nullable();
            $table->unsignedInteger('cartons_ready')->nullable();
            $table->unsignedInteger('cartons_shipped')->nullable();
            $table->integer('balance_cartons')->nullable();
            $table->unsignedInteger('carton_of_order')->nullable();
            $table->unsignedInteger('pa_cartons')->nullable();
            $table->unsignedInteger('final_cartons')->nullable();
            $table->string('bin_no')->nullable();
            $table->string('truck_or_container')->nullable();
            $table->decimal('cbm', 10, 3)->nullable();
            $table->text('remark')->nullable();
            $table->json('raw_data')->nullable();
            $table->timestamps();
            $table->index(['observation_type', 'observed_on']);
            $table->index(['source_sheet', 'source_row']);
        });

        Schema::create('shipment_batches', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_no', 80)->unique();
            $table->string('reference_no')->nullable();
            $table->string('truck_or_container')->nullable();
            $table->string('status', 20)->default('prepared');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamps();
        });

        Schema::create('carton_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carton_id')->constrained()->restrictOnDelete();
            $table->foreignId('stage_id')->constrained('process_stages')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('shipment_batch_id')->nullable()->constrained('shipment_batches')->nullOnDelete();
            $table->string('event_type', 30)->default('scan');
            $table->string('event_status', 30)->default('recorded');
            $table->timestamp('event_time')->useCurrent();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['carton_id', 'event_time']);
        });

        Schema::create('inspection_records', function (Blueprint $table) {
            $table->id();
            $table->string('batch_ref')->index();
            $table->foreignId('sample_carton_id')->nullable()->constrained('cartons')->nullOnDelete();
            $table->foreignId('inspector_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('inspection_time')->useCurrent();
            $table->string('result', 20);
            $table->unsignedSmallInteger('sample_quantity')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('shipment_batch_cartons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('carton_id')->constrained()->restrictOnDelete()->unique();
            $table->timestamp('confirmed_out_at')->nullable();
            $table->timestamps();
            $table->unique(['shipment_batch_id', 'carton_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_batch_cartons');
        Schema::dropIfExists('inspection_records');
        Schema::dropIfExists('carton_events');
        Schema::dropIfExists('shipment_batches');
        Schema::dropIfExists('warehouse_observations');
        Schema::dropIfExists('cartons');
        Schema::dropIfExists('process_stages');
    }
};
