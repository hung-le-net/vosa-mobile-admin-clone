<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transport_schedules', function (Blueprint $table) {
            $table->double('total_production', 15, 3)->nullable()->default(0)->change();
            $table->double('total_production_actual', 15, 3)->nullable()->default(0)->change();
        });
        Schema::table('vessel_voyages', function (Blueprint $table) {
            $table->double('cargo_weight', 15, 3)->nullable()->default(0)->change();
            $table->double('tare_weight', 15, 3)->nullable()->default(0)->change();
        });
        Schema::table('voyage_barges', function (Blueprint $table) {
            $table->double('reg_quantity', 15, 3)->nullable()->default(0)->change();
            $table->double('delivery_quantity', 15, 3)->nullable()->default(0)->change();
            $table->double('loaded', 15, 3)->nullable()->default(0)->change();
            $table->double('discharged', 15, 3)->nullable()->default(0)->change();
        });
        Schema::table('voyage_barge_details', function (Blueprint $table) {
            $table->double('reg_quantity', 15, 3)->nullable()->default(0)->change();
            $table->double('receive_quantity', 15, 3)->nullable()->default(0)->change();
        });
        Schema::table('transport_schedule_details', function (Blueprint $table) {
            $table->double('quantity', 15, 3)->nullable()->default(0)->change();
            $table->double('loaded', 15, 3)->nullable()->default(0)->change();
            $table->double('discharged', 15, 3)->nullable()->default(0)->change();
        });
        Schema::table('schedule_bls', function (Blueprint $table) {
            $table->double('reg_quantity', 15, 3)->nullable()->default(0)->change();
            $table->double('receive_quantity', 15, 3)->nullable()->default(0)->change();
            $table->double('unloading_quantity', 15, 3)->nullable()->default(0)->change();
            $table->double('warehouse_quantity', 15, 3)->nullable()->default(0)->change();
        });
        Schema::table('schedule_ports', function (Blueprint $table) {
            $table->double('reg_quantity', 15, 3)->nullable()->default(0)->change();
            $table->double('receive_quantity', 15, 3)->nullable()->default(0)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_schedules', function (Blueprint $table) {
            $table->double('total_production', 15, 2)->nullable()->change();
            $table->double('total_production_actual', 15, 2)->nullable()->change();
        });
        Schema::table('vessel_voyages', function (Blueprint $table) {
            $table->double('cargo_weight', 15, 2)->nullable()->change();
            $table->double('tare_weight', 15, 2)->nullable()->change();
        });
        Schema::table('voyage_barges', function (Blueprint $table) {
            $table->double('reg_quantity', 15, 2)->nullable()->change();
            $table->double('delivery_quantity', 15, 2)->nullable()->change();
            $table->double('loaded', 15, 2)->nullable()->change();
            $table->double('discharged', 15, 2)->nullable()->change();
        });
        Schema::table('voyage_barge_details', function (Blueprint $table) {
            $table->double('reg_quantity', 15, 2)->nullable()->change();
            $table->double('receive_quantity', 15, 2)->nullable()->change();
        });
        Schema::table('transport_schedule_details', function (Blueprint $table) {
            $table->double('quantity', 15, 2)->nullable()->change();
            $table->double('loaded', 15, 2)->nullable()->change();
            $table->double('discharged', 15, 2)->nullable()->change();
        });
        Schema::table('schedule_bls', function (Blueprint $table) {
            $table->double('reg_quantity', 15, 2)->nullable()->change();
            $table->double('receive_quantity', 15, 2)->nullable()->change();
            $table->double('unloading_quantity', 15, 2)->nullable()->change();
            $table->double('warehouse_quantity', 15, 2)->nullable()->change();
        });
        Schema::table('schedule_ports', function (Blueprint $table) {
            $table->double('reg_quantity', 15, 2)->nullable()->change();
            $table->double('receive_quantity', 15, 2)->nullable()->change();
        });
    }
};
