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
        Schema::table('transport_trucks', function (Blueprint $table) {
            $table->integer('total_picked_up_quantity')->default(0)->nullable();
            $table->integer('total_picked_up_count')->default(0)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_trucks', function (Blueprint $table) {
            $table->dropColumn('total_picked_up_quantity');
            $table->dropColumn('total_picked_up_count');
        });
    }
};
