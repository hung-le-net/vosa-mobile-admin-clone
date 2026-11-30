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
        Schema::table('w_transport_orders', function (Blueprint $table) {
            // add new column w_vessel_voyage_id
            if (!Schema::hasColumn('w_transport_orders', 'w_vessel_voyage_id')) {
                $table->unsignedBigInteger('w_vessel_voyage_id')->nullable();
                $table->foreign('w_vessel_voyage_id')->references('id')->on('w_vessel_voyages');
            }
            // drop column vessel_voyage_id
            if (Schema::hasColumn('w_transport_orders', 'vessel_voyage_id')) {
                $table->dropForeign('w_transport_orders_vessel_voyage_id_foreign');
                $table->dropColumn('vessel_voyage_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_transport_orders', function (Blueprint $table) {
            // drop new column w_vessel_voyage_id
            if (Schema::hasColumn('w_transport_orders', 'w_vessel_voyage_id')) {
                $table->dropForeign('w_transport_orders_w_vessel_voyage_id_foreign');
                $table->dropColumn('w_vessel_voyage_id');
            }
            // add column vessel_voyage_id
            if (!Schema::hasColumn('w_transport_orders', 'vessel_voyage_id')) {
                $table->unsignedBigInteger('vessel_voyage_id')->nullable(false);
                $table->foreign('vessel_voyage_id')->references('id')->on('vessel_voyages');
            }
        });
    }
};
