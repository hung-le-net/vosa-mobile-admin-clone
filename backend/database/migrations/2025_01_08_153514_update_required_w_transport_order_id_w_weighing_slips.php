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
            $table->dropForeign(['w_transport_order_id']);
        });

        Schema::table('w_weighing_slips', function (Blueprint $table) {
            $table->unsignedBigInteger('w_transport_order_id')->nullable(false)->change();
        });

        Schema::table('w_weighing_slips', function (Blueprint $table) {
            $table->foreign('w_transport_order_id')
                ->references('id')->on('w_transport_orders')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_weighing_slips', function (Blueprint $table) {
            $table->unsignedBigInteger('w_transport_order_id')->nullable()->change();
        });
    }
};
