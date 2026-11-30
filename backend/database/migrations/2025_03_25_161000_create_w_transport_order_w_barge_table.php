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
        Schema::create('w_transport_order_w_barge', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w_transport_order_id');
            $table->unsignedBigInteger('w_barge_id');
            $table->timestamps();

            $table->foreign('w_transport_order_id')->references('id')->on('w_transport_orders')->onDelete('cascade');
            $table->foreign('w_barge_id')->references('id')->on('w_barges')->onDelete('cascade');

            $table->unique(['w_transport_order_id', 'w_barge_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('w_transport_order_w_barge');
    }
};
