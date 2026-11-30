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
        Schema::create('w_vessel_voyage_w_barge', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w_vessel_voyage_id');
            $table->unsignedBigInteger('w_barge_id');
            $table->foreign('w_vessel_voyage_id')->references('id')->on('w_vessel_voyages')->onDelete('cascade');
            $table->foreign('w_barge_id')->references('id')->on('w_barges')->onDelete('cascade');
            $table->unique(['w_vessel_voyage_id', 'w_barge_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('w_vessel_voyage_w_barge');
    }
};
