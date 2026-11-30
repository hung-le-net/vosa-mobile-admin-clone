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
        Schema::create('w_transport_order_export_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w_transport_order_id')->nullable();
            $table->foreign('w_transport_order_id')->references('id')->on('w_transport_orders');
            $table->unsignedBigInteger('warehouse_good_id')->nullable();
            $table->foreign('warehouse_good_id')->references('id')->on('warehouse_goods');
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
        Schema::dropIfExists('w_transport_order_export_details');
    }
};
