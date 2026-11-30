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
        Schema::create('vessel_voyages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vessel_id')->nullable();
            $table->unsignedBigInteger('location_from')->nullable();
            $table->unsignedBigInteger('location_to')->nullable();
            $table->string('voyage_no')->unique(true)->nullable();
            $table->date('from_date')->nullable();
            $table->date('to_date')->nullable();
            $table->date('arriving_date')->nullable();
            $table->string('loading_port')->nullable();
            $table->string('discharge_port')->nullable();
            $table->double('cargo_weight')->nullable();
            $table->double('tare_weight')->nullable();
            $table->foreign('vessel_id')->references('id')->on('vessels')->onDelete('cascade');
            $table->foreign('location_from')->references('id')->on('locations')->onDelete('cascade');
            $table->foreign('location_to')->references('id')->on('locations')->onDelete('cascade');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vessel_voyages');
    }
};
