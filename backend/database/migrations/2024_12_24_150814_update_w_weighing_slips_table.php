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
        Schema::table('w_weighing_slips', function (Blueprint $table) {
            if (!Schema::hasColumn('w_weighing_slips', 'car_plate')) {
                $table->string('car_plate')->nullable(false);
            }
            // good_id
            if (!Schema::hasColumn('w_weighing_slips', 'good_id')) {
                $table->unsignedBigInteger('good_id')->nullable(false);
                $table->foreign('good_id')->references('id')->on('goods')->onDelete('cascade');
            }
            //driver_name can be null
            if (Schema::hasColumn('w_weighing_slips', 'driver_name')) {
                $table->string('driver_name')->nullable()->change();
            }
            // warehouse_id
            if (!Schema::hasColumn('w_weighing_slips', 'warehouse_id')) {
                $table->unsignedBigInteger('warehouse_id')->nullable(false);
                $table->foreign('warehouse_id')->references('id')->on('warehouses')->onDelete('cascade');
            }
            // vessel_voyage_id
            if (!Schema::hasColumn('w_weighing_slips', 'w_vessel_voyage_id')) {
                $table->unsignedBigInteger('w_vessel_voyage_id')->nullable(false);
                $table->foreign('w_vessel_voyage_id')->references('id')->on('vessel_voyages')->onDelete('cascade');
            }
            // owner_good_id
            if (!Schema::hasColumn('w_weighing_slips', 'owner_good_id')) {
                $table->unsignedBigInteger('owner_good_id')->nullable(false);
                $table->foreign('owner_good_id')->references('id')->on('partners')->onDelete('cascade');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_weighing_slips', function (Blueprint $table) {
            if (Schema::hasColumn('w_weighing_slips', 'car_plate')) {
                $table->dropColumn('car_plate');
            }
            if (Schema::hasColumn('w_weighing_slips', 'good_id')) {
                $table->dropForeign(['good_id']);
                $table->dropColumn('good_id');
            }
            if (Schema::hasColumn('w_weighing_slips', 'driver_name')) {
                $table->dropColumn('driver_name');
            }
            if (Schema::hasColumn('w_weighing_slips', 'warehouse_id')) {
                $table->dropForeign(['warehouse_id']);
                $table->dropColumn('warehouse_id');
            }
            if (Schema::hasColumn('w_weighing_slips', 'w_vessel_voyage_id')) {
                $table->dropForeign(['w_vessel_voyage_id']);
                $table->dropColumn('w_vessel_voyage_id');
            }
            if (Schema::hasColumn('w_weighing_slips', 'owner_good_id')) {
                $table->dropForeign(['owner_good_id']);
                $table->dropColumn('owner_good_id');
            }
        });
    }
};
