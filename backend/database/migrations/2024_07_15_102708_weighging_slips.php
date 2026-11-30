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
        Schema::create('weighing_slips', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transport_order_id')->nullable();
            $table->unsignedBigInteger('good_unit_id')->nullable(false);
            $table->unsignedBigInteger('weighing_staff_id')->nullable(false);
            $table->unsignedBigInteger('weighing_id')->nullable(false);
            $table->unsignedBigInteger('voyage_barge_id')->nullable(false);
            $table->string('ro');
            $table->string('bol');
            $table->dateTime('weighing_date')->nullable(false);
            $table->integer('packaging_num');
            $table->double('packaging_weight');
            $table->string('slip_number')->nullable();
            $table->string('car_plate')->nullable();
            $table->string('seal_number')->nullable();
            $table->double('netweight');
            $table->double('grossweight');
            $table->double('in_weight');
            $table->double('out_weight');
            $table->dateTime('date_in')->nullable(false);
            $table->dateTime('date_out')->nullable(false);
            $table->string('driver_name');
            $table->dateTime('ship_arrival_date')->nullable(false);
            $table->enum('input_mode', ['manual', 'auto'])->default('auto');
            $table->foreign('weighing_staff_id')->references('id')->on('staffs');
            $table->foreign('good_unit_id')->references('id')->on('good_units');
            $table->foreign('transport_order_id')->references('id')->on('transport_orders');
            $table->foreign('weighing_id')->references('id')->on('weighings');
            $table->foreign('voyage_barge_id')->references('id')->on('voyage_barges');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weighing_slips');
    }
};
