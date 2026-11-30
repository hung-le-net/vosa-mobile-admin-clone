<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('weighing_slip_splits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_request')->nullable();

            // Các trường từ sub_slips trong SplitWarehouseWeighingSlipCreateRequest
            $table->string('slip_number');
            $table->date('date_in');
            $table->date('date_out');
            $table->unsignedBigInteger('good_id')->nullable();
            $table->unsignedBigInteger('partner_id');
            $table->decimal('packaging_num', 15, 3);
            $table->decimal('packaging_weight', 15, 3);
            $table->decimal('in_weight', 15, 3);
            $table->decimal('out_weight', 15, 3);
            $table->decimal('delivered', 15, 3)->nullable();
            $table->string('car_plate')->nullable();

            // Timestamps
            $table->timestamps();
            $table->softDeletes();

            // Foreign keys
            $table->foreign('id_request')->references('id')->on('weighing_slip_requests')->onDelete('cascade');
            $table->foreign('good_id')->references('id')->on('goods')->onDelete('set null');
            $table->foreign('partner_id')->references('id')->on('partners')->onDelete('restrict');

            // Indexes
            $table->unique(['slip_number', 'id_request']);
            $table->index('id_request');
            $table->index('slip_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weighing_slip_splits');
    }
};
