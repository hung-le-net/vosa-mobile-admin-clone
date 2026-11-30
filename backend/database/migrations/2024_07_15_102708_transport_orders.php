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
    Schema::create('transport_orders', function (Blueprint $table) {
        $table->id();
        $table->datetime('order_date');
        $table->enum('good_direction', ['in', 'out']);
        $table->unsignedBigInteger('warehouse_good_id');
        $table->unsignedBigInteger('warehouse_id');
        $table->double('total_weight');
        $table->double('total_weight_actual');
        $table->text('note');
        $table->enum('state', ['open','close', 'finish']);
        $table->unsignedBigInteger('weighiging_id');
        $table->unsignedBigInteger('receiver_id');
        $table->foreign('warehouse_good_id')->references('id')->on('warehouse_goods');
        $table->foreign('warehouse_id')->references('id')->on('warehouses');
        $table->foreign('weighiging_id')->references('id')->on('weighings');
        $table->foreign('receiver_id')->references('id')->on('partners');
        $table->timestamps();
        $table->softDeletes();
    });}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transport_orders');
    }
};
