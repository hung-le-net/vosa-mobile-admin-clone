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
        Schema::table('service_weighing_plan_details', function (Blueprint $table) {
            // Drop foreign key first
            $table->dropForeign(['unit_id']);

            // Modify column to allow null
            $table->unsignedBigInteger('unit_id')->nullable()->change();

            // Add foreign key back with onDelete('set null')
            $table->foreign('unit_id')->references('id')->on('units')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_weighing_plan_details', function (Blueprint $table) {
            // Drop foreign key
            $table->dropForeign(['unit_id']);

            // Make column not nullable
            $table->unsignedBigInteger('unit_id')->nullable(false)->change();

            // Add foreign key back with onDelete('restrict')
            $table->foreign('unit_id')->references('id')->on('units')->onDelete('restrict');
        });
    }
};
