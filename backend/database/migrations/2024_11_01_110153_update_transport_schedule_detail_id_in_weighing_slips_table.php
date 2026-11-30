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
        Schema::table('weighing_slips', function (Blueprint $table) {
            $table->unsignedBigInteger('transport_schedule_detail_id')->nullable();
            $table->foreign('transport_schedule_detail_id')->references('id')->on('transport_schedule_details');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('weighing_slips', function (Blueprint $table) {
            $table->dropForeign(['transport_schedule_detail_id']);
            $table->dropColumn('transport_schedule_detail_id');
        });
    }
};
