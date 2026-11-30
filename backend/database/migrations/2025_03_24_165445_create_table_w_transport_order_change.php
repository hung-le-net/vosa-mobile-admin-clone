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
        Schema::create('w_transport_order_changes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w_transport_order_import_id');
            $table->foreign('w_transport_order_import_id')->references('id')->on('w_transport_orders')->onDelete('cascade');
            $table->unsignedBigInteger('warehouse_import_id');
            $table->foreign('warehouse_import_id')->references('id')->on('warehouses')->onDelete('cascade');
            $table->unsignedBigInteger('w_transport_order_export_id');
            $table->foreign('w_transport_order_export_id')->references('id')->on('w_transport_orders')->onDelete('cascade');
            $table->unsignedBigInteger('warehouse_export_id');
            $table->foreign('warehouse_export_id')->references('id')->on('warehouses')->onDelete('cascade');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('w_transport_order_changes');
    }
};
