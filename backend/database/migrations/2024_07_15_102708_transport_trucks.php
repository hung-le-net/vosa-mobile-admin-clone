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
    Schema::create('transport_trucks', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('transport_order_id');
        $table->string('car_plate')->nullable(false);
        $table->string('driver_name');
        $table->text('note');
        $table->foreign('transport_order_id')->references('id')->on('transport_orders');
        $table->timestamps();
        $table->softDeletes();
    });}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transport_trucks');
    }
};
