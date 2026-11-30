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
        if (!Schema::hasColumn('weighing_slips', 'schedule_bl_id')) {
            Schema::table('weighing_slips', function (Blueprint $table) {
                $table->unsignedBigInteger('schedule_bl_id')->nullable();
                $table->foreign('schedule_bl_id')->references('id')->on('schedule_bls');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('weighing_slips', 'schedule_bl_id')) {
            Schema::table('weighing_slips', function (Blueprint $table) {
                $table->dropForeign(['schedule_bl_id']);
                $table->dropColumn(['schedule_bl_id']);
            });
        }
    }
};
