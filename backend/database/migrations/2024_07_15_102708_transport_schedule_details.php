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
        Schema::create('transport_schedule_details', function (Blueprint $table) {
            $table->id();
            $table->string('schedule_number')->nullable();
            $table->unsignedBigInteger('schedule_id')->nullable();
            $table->unsignedBigInteger('voyage_barge_id')->nullable();
            $table->unsignedBigInteger('shift_id')->nullable();
            $table->dateTime('op_date')->nullable();
            $table->double('discharged')->nullable();
            $table->double('loaded')->nullable();
            $table->foreign('schedule_id')->references('id')->on('transport_schedules');
            $table->foreign('voyage_barge_id')->references('id')->on('voyage_barges');
            $table->foreign('shift_id')->references('id')->on('shifts');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transport_schedule_details');
    }
};
