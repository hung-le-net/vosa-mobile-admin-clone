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
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

	// Step 1: Delete all records from dependent tables
        DB::table('w_transport_order_export_details')->truncate();
        DB::table('warehouse_goods')->truncate();

        // Step 2: Drop foreign key constraints
        Schema::table('warehouse_goods', function (Blueprint $table) {
            $table->dropForeign(['w_vessel_voyage_id']);
            $table->dropForeign(['good_quality_id']);
        });

        // Step 3: Alter the columns (use raw SQL if `change()` doesn't work)
        DB::statement('ALTER TABLE warehouse_goods MODIFY w_vessel_voyage_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE warehouse_goods MODIFY good_quality_id BIGINT UNSIGNED NOT NULL');

        // Step 4: Recreate foreign key constraints
        Schema::table('warehouse_goods', function (Blueprint $table) {
            $table->foreign('w_vessel_voyage_id')
                ->references('id')
                ->on('w_vessel_voyages')
                ->onDelete('cascade');

            $table->foreign('good_quality_id')
                ->references('id')
                ->on('good_qualities')
                ->onDelete('cascade');
        });
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('warehouse_goods', function (Blueprint $table) {
            //
        });
    }
};
