<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('w_transport_order_import_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w_transport_order_id')->nullable();
            $table->foreign('w_transport_order_id')->references('id')->on('w_transport_orders');
            $table->unsignedBigInteger('good_id');
            $table->foreign('good_id')->references('id')->on('goods');
            $table->unsignedBigInteger('good_unit_id');
            $table->foreign('good_unit_id')->references('id')->on('units');
            $table->unsignedBigInteger('packaging_unit_id');
            $table->foreign('packaging_unit_id')->references('id')->on('units');
            $table->unsignedBigInteger('good_quality_id');
            $table->foreign('good_quality_id')->references('id')->on('good_qualities');
            $table->double('total_weight', 15, 3)->nullable();
            $table->double('amount', 15, 3)->nullable();
            $table->text('note')->nullable();
            $table->string('created_by')->nullable();
            $table->string('created_signature')->nullable();
            $table->string('updated_by')->nullable();
            $table->string('updated_signature')->nullable();
            $table->string('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('w_transport_order_import_details');
    }
};
