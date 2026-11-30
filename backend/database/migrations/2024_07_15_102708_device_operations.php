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
        Schema::create('device_operations', function (Blueprint $table) {
            $table->id();
            $table->string('display_name')->nullable(false);
            $table->string('device_id')->nullable(false);
            $table->unsignedBigInteger('vessel_voyage_id')->nullable();
            $table->unsignedBigInteger('voyage_barge_id')->nullable();
            $table->unsignedBigInteger('operation_id');
            $table->datetime('date_start');
            $table->datetime('date_end');
            $table->foreign('vessel_voyage_id')->references('id')->on('vessel_voyages');
            $table->foreign('voyage_barge_id')->references('id')->on('voyage_barges');
            $table->foreign('operation_id')->references('id')->on('transport_schedules');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_operations');
    }
};
