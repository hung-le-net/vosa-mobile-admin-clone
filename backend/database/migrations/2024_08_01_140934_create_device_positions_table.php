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
        Schema::create('device_positions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('device_id');
            $table->unsignedBigInteger('device_operation_id');
            $table->double('lat')->nullable();
            $table->double('long')->nullable();
            $table->string('position')->nullable();
            $table->dateTime('data_date')->nullable();
            $table->enum('status', ['Type1', 'Type2', 'Type3']);
            $table->foreign('device_id')->references('id')->on('devices');
            $table->foreign('device_operation_id')->references('id')->on('device_operations');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_positions');
    }
};
