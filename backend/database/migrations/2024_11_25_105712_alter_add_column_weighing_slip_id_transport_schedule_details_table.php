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
        Schema::table('transport_schedule_details', function (Blueprint $table) {
            $table->unsignedBigInteger('weighing_slip_id')->nullable()->after('schedule_number');
            $table->foreign('weighing_slip_id')->references('id')->on('weighing_slips')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_schedule_details', function (Blueprint $table) {
            $table->dropForeign(['weighing_slip_id']);
            $table->dropColumn('weighing_slip_id');
        });
    }
};
