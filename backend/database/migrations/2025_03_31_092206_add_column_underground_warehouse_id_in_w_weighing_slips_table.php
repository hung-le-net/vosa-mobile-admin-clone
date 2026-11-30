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
            if (!Schema::hasColumn('w_weighing_slips', 'underground_warehouse_id')) {
                $table->unsignedBigInteger('underground_warehouse_id')->nullable();
                $table->foreign('underground_warehouse_id')->references('id')->on('underground_warehouses')->onDelete('cascade');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_weighing_slips', function (Blueprint $table) {
            if (Schema::hasColumn('w_weighing_slips', 'underground_warehouse_id')) {
                $table->dropForeign(['underground_warehouse_id']);
                $table->dropColumn('underground_warehouse_id');
            }
        });
    }
};
