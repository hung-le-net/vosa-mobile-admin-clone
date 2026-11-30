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
            if (!Schema::hasColumn('w_weighing_slips', 'w_barge_id')) {
                $table->unsignedBigInteger('w_barge_id')->nullable()->after('w_transport_order_id');
                $table->foreign('w_barge_id')->references('id')->on('w_barges')->onDelete('cascade');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_weighing_slips', function (Blueprint $table) {
            if (Schema::hasColumn('w_weighing_slips', 'w_barge_id')) {
                $table->dropColumn('w_barge_id');
            }
        });
    }
};
