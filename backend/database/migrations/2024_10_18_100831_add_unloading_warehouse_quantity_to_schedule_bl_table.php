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
            $table->integer('unloading_quantity')->default(0)->after('receive_quantity');
            $table->integer('warehouse_quantity')->default(0)->after('unloading_quantity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schedule_bls', function (Blueprint $table) {
            $table->dropColumn('unloading_quantity');
            $table->dropColumn('warehouse_quantity');
        });
    }
};
