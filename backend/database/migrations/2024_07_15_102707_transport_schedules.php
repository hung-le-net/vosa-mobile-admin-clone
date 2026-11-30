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
        Schema::create('transport_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable(false);
            $table->string('voyage_vessel')->nullable();
            $table->unsignedBigInteger('vessel_voyage_id')->nullable();
            $table->dateTime('date_start')->nullable();
            $table->dateTime('date_end')->nullable();
            $table->double('total_production')->nullable();
            $table->double('total_production_actual')->nullable();
            $table->enum('good_direction', ['in', 'out'])->default('in');
            $table->integer('step')->nullable();
            $table->integer('status')->nullable();
            $table->foreign('vessel_voyage_id')->references('id')->on('vessel_voyages');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transport_schedules');
    }
};
