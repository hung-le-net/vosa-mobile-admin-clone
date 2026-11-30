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
        Schema::table('weighing_slips', function (Blueprint $table) {
            if (Schema::hasColumn('weighing_slips', 'warehouse_id')) {
                $table->dropForeign(['warehouse_id']);
                $table->dropColumn('warehouse_id');
            }
            if (!Schema::hasColumn('weighing_slips', 'warehouse_name')) {
                $table->string('warehouse_name')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('weighing_slips', function (Blueprint $table) {
            if (Schema::hasColumn('weighing_slips', 'warehouse_name')) {
                $table->dropColumn('warehouse_name');
            }
            if (!Schema::hasColumn('weighing_slips', 'warehouse_id')) {
                $table->unsignedBigInteger('warehouse_id')->nullable();
            }
            if (Schema::hasTable('warehouses') && !Schema::hasColumn('weighing_slips', 'warehouse_id')) {
                $table->foreign('warehouse_id')->references('id')->on('warehouses');
            }
        });
    }
};
