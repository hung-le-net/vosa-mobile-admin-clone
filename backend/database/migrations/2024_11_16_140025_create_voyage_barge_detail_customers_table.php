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
        Schema::create('voyage_barge_detail_customers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('voyage_barge_detail_id');
            $table->unsignedBigInteger('destination_port_id');
            $table->foreign('voyage_barge_detail_id')->references('id')->on('voyage_barge_details')->onDelete('cascade');
            $table->unsignedBigInteger('partner_id');
            $table->double('amount')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('voyage_barge_detail_customers');
    }
};
