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
        Schema::create('voyage_barge_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('voyage_barge_id')->nullable();
            $table->foreign('voyage_barge_id')->references('id')->on('voyage_barges');
            $table->unsignedBigInteger('vessel_voyage_id')->nullable();
            $table->foreign('vessel_voyage_id')->references('id')->on('vessel_voyages');
            $table->unsignedBigInteger('device_id')->nullable();
            $table->foreign('device_id')->references('id')->on('devices');
            $table->unsignedBigInteger('barge_status_id')->nullable();
            $table->foreign('barge_status_id')->references('id')->on('barge_statuses');
            $table->dateTime('log_date');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('voyage_barge_logs');
    }
};
