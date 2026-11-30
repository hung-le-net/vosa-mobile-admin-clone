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
        Schema::table('voyage_barge_details', function (Blueprint $table) {
            $table->unsignedBigInteger('schedule_bl_id')->nullable()->after('voyage_barge_id');
            $table->foreign('schedule_bl_id')->references('id')->on('schedule_bls');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('voyage_barge_details', function (Blueprint $table) {
            $table->dropForeign(['schedule_bl_id']);
            $table->dropColumn('schedule_bl_id');
        });
    }
};
