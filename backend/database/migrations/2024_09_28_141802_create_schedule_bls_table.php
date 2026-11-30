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
        Schema::create('schedule_bls', function (Blueprint $table) {
            $table->id();
            $table->string('bl_no');
            $table->unsignedBigInteger('transport_schedule_id');
            $table->unsignedBigInteger('good_owner_id');
            $table->unsignedBigInteger('good_id');
            $table->foreign('good_owner_id')->references('id')->on('partners');
            $table->foreign('good_id')->references('id')->on('goods');
            $table->foreign('transport_schedule_id')->references('id')->on('transport_schedules');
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
        Schema::dropIfExists('schedule_bls');
    }
};
