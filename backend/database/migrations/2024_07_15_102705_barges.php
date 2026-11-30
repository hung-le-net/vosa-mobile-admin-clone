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
    Schema::create('barges', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable(false);
        $table->string('identify_number')->nullable(false);
        $table->double('tonnage');
        $table->unsignedBigInteger('barge_status_id');
        $table->foreign('barge_status_id')->references('id')->on('barge_statuses');
        $table->timestamps();
        $table->softDeletes();
    });}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('barges');
    }
};
