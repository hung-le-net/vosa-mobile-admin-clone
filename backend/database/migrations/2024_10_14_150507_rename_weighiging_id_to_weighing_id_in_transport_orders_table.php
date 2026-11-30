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
        Schema::table('transport_orders', function (Blueprint $table) {
            // Rename the column
            $table->renameColumn('weighiging_id', 'weighing_id');
            $table->unsignedBigInteger('transport_schedule_detail_id')->nullable();
            $table->foreign('transport_schedule_detail_id')->references('id')->on('transport_schedule_details');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_orders', function (Blueprint $table) {
            // Drop the foreign key and column first before renaming back the original column
            $table->dropForeign(['transport_schedule_detail_id']);
            $table->dropColumn('transport_schedule_detail_id');

            // Rename the column back to its original name
            $table->renameColumn('weighing_id', 'weighiging_id');
        });
    }
};
