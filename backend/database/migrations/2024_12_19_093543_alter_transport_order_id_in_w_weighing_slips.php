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
            $table->dropColumn('transport_order_id');

            $table->unsignedBigInteger('w_transport_order_id')->nullable()->after('id');
            $table->foreign('w_transport_order_id')
                ->references('id')
                ->on('w_transport_orders')
                ->onDelete('set null');

            $table->dropForeign(['packaging_unit_id']);
            $table->foreign('packaging_unit_id')
                ->references('id')
                ->on('good_units');

            $table->foreign('weighing_staff_id')
                ->references('id')
                ->on('staffs');

            $table->dropColumn('voyage_barge_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_weighing_slips', function (Blueprint $table) {
            $table->dropForeign(['w_transport_order_id']);
            $table->dropColumn('w_transport_order_id');

            $table->unsignedBigInteger('transport_order_id')->nullable()->after('id');

            $table->dropForeign(['packaging_unit_id']);
            $table->foreign('packaging_unit_id')->references('id')->on('units');

            $table->dropForeign(['weighing_staff_id']);
            
            $table->unsignedBigInteger('voyage_barge_id');
        });
    }
};
