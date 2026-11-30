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
        Schema::table('w_transport_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('vessel_id')->nullable();
            $table->foreign('vessel_id')->references('id')->on('vessels');
            $table->string('vessel_voyage_num')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_transport_orders', function (Blueprint $table) {
            $table->dropForeign(['vessel_id']);
            $table->dropColumn('vessel_id');
            $table->dropColumn('vessel_voyage_num');
        });
    }
};
