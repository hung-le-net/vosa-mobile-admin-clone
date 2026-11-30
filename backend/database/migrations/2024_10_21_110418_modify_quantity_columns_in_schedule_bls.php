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
        Schema::table('schedule_bls', function (Blueprint $table) {
            // Modify the columns to double
            $table->double('unloading_quantity', 15, 2)->change();
            $table->double('warehouse_quantity', 15, 2)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schedule_bls', function (Blueprint $table) {
            // Revert the columns back to integer
            $table->integer('unloading_quantity')->change();
            $table->integer('warehouse_quantity')->change();
        });
    }
};
