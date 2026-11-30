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
        Schema::table('transport_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')->nullable(true)->change();
            $table->unsignedBigInteger('warehouse_good_id')->nullable(true)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')->nullable(false)->change();
            $table->unsignedBigInteger('warehouse_good_id')->nullable(true)->change();
        });
    }
};
