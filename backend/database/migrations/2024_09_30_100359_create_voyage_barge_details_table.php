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
        Schema::create('voyage_barge_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('voyage_barge_id');
            $table->unsignedBigInteger('owner_good_id');
            $table->unsignedBigInteger('good_id');
            $table->unsignedBigInteger('unit_id');
            $table->double('reg_quantity')->nullable();
            $table->double('receive_quantity')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('voyage_barge_details');
    }
};
