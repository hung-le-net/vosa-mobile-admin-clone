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
        Schema::create('w_transport_order_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w_transport_order_id');
            $table->foreign('w_transport_order_id')->references('id')->on('w_transport_orders');
            $table->integer('state');
            $table->dateTimeTz('log_date');
            $table->string('activity');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('w_transport_order_logs');
    }
};
