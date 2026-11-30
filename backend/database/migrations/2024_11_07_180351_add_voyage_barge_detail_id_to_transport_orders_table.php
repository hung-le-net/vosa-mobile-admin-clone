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
            $table->unsignedBigInteger('voyage_barge_detail_id')->nullable();
            $table->foreign('voyage_barge_detail_id')->references('id')->on('voyage_barge_details');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_orders', function (Blueprint $table) {
            $table->dropForeign(['voyage_barge_detail_id']);
            $table->dropColumn('voyage_barge_detail_id');
        });
    }
};
