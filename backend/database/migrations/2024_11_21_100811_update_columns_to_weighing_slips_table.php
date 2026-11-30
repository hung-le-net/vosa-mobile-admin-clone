<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('weighing_slips', function (Blueprint $table) {
            $table->string('ro')->nullable()->change();
            $table->integer('packaging_num')->default(0)->change();
            $table->double('packaging_weight')->default(0)->change();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->foreign('warehouse_id')->references('id')->on('warehouses');
            DB::table('units')->updateOrInsert(
                ['id' => 2],
                ['name' => 'KG', 'unit_conversion_ratio' => 1000, 'created_at' => now(), 'updated_at' => now()]
            );
            $table->dropForeign(['good_unit_id']);
            $table->foreign('good_unit_id')->references('id')->on('units')->change();
            $table->unsignedBigInteger('good_unit_id')->default(2)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('weighing_slips', function (Blueprint $table) {
            $table->string('ro')->nullable(false)->change();
            $table->dropForeign(['warehouse_id']);
            $table->dropColumn(['warehouse_id']);
        });
    }
};
