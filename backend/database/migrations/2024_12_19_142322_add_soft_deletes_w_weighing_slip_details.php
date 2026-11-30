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
        Schema::table('w_weighing_slip_details', function (Blueprint $table) {
            $table->dropForeign(['packaging_unit_id']);
            $table->foreign('packaging_unit_id')->references('id')->on('good_units')->onDelete('cascade');

            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_weighing_slip_details', function (Blueprint $table) {
            $table->dropForeign(['packaging_unit_id']);
            $table->foreign('packaging_unit_id')->references('id')->on('units')->onDelete('cascade');

            $table->dropSoftDeletes();
        });
    }
};
