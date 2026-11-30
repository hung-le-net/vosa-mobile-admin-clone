<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('w_transport_trucks')->delete();
        DB::table('w_transport_order_export_details')->delete();
        DB::table('w_transport_order_import_details')->delete();
        DB::table('w_transport_orders')->delete();

        Schema::table('w_transport_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')->nullable(false)->change();
            $table->unsignedBigInteger('w_vessel_voyage_id')->nullable(false)->change();
            $table->unsignedBigInteger('partner_id')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_transport_orders', function (Blueprint $table) {
            $table->integer('warehouse_id')->nullable()->change();
            $table->integer('w_vessel_voyage_id')->nullable()->change();
            $table->integer('partner_id')->nullable()->change();
        });
    }
};
