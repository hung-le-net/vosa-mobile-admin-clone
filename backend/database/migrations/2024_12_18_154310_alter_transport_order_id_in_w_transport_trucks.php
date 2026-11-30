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
        Schema::table('w_transport_trucks', function (Blueprint $table) {
            $table->dropForeign(['transport_order_id']);
            $table->dropColumn('transport_order_id');

            $table->unsignedBigInteger('w_transport_order_id')->nullable()->after('id');
            $table->foreign('w_transport_order_id')->references('id')->on('w_transport_orders');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_transport_trucks', function (Blueprint $table) {
            $table->dropForeign(['w_transport_order_id']);
            $table->dropColumn('w_transport_order_id');

            $table->unsignedBigInteger('transport_order_id')->nullable()->after('id');
            $table->foreign('transport_order_id')->references('id')->on('transport_orders');
        });
    }
};
