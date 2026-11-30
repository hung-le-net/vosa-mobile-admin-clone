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
        Schema::table('transport_trucks', function (Blueprint $table) {
            $table->unsignedBigInteger('transport_schedule_id')->nullable();
            $table->foreign('transport_schedule_id')->references('id')->on('transport_schedules');

            $table->unsignedBigInteger(column: 'good_owner_id')->nullable();
            $table->foreign('good_owner_id')->references('id')->on('partners');

            $table->unsignedBigInteger(column: 'weighing_id')->nullable();
            $table->foreign('weighing_id')->references('id')->on('weighings');

            $table->unsignedBigInteger(column: 'warehouse_id')->nullable();
            $table->foreign('warehouse_id')->references('id')->on('warehouses');

            $table->unsignedBigInteger('transport_order_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_trucks', function (Blueprint $table) {
            $table->dropForeign(['transport_schedule_id']);
            $table->dropColumn('transport_schedule_id');
            $table->dropForeign(['good_owner_id']);
            $table->dropColumn('good_owner_id');
            $table->dropForeign(['weighing_id']);
            $table->dropColumn('weighing_id');
            $table->dropForeign(['warehouse_id']);
            $table->dropColumn('warehouse_id');
        });
    }
};
