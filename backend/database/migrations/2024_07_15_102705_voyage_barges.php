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
        Schema::create('voyage_barges', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barge_id')->nullable();
            $table->unsignedBigInteger('transport_schedule_id')->nullable();
            $table->unsignedBigInteger('location_from')->nullable();
            $table->unsignedBigInteger('location_to')->nullable();
            $table->date('from_date')->nullable();
            $table->date('to_date')->nullable();
            $table->double('reg_quantity')->nullable();
            $table->double('delivery_quantity')->nullable();
            $table->double('loaded')->nullable();
            $table->double('discharged')->nullable();
            $table->string('status')->nullable();
            $table->foreign('barge_id')->references('id')->on('barges')->onDelete('cascade');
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
        Schema::dropIfExists('voyage_barges');
    }
};
