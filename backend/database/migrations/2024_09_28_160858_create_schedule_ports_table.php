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
        Schema::create('schedule_ports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transport_schedule_id');
            $table->unsignedBigInteger('schedule_bl_id')->nullable();
            $table->unsignedBigInteger('location_id')->nullable();
            $table->foreign('transport_schedule_id')->references('id')->on('transport_schedules');
            $table->foreign('schedule_bl_id')->references('id')->on('schedule_bls');
            $table->foreign('location_id')->references('id')->on('locations');
            $table->double('reg_quantity')->default(0);
            $table->double('receive_quantity')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_ports');
    }
};
