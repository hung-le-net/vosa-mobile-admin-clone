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
        Schema::table('voyage_barge_detail_customers', function (Blueprint $table) {
            if (!Schema::hasColumn('voyage_barge_detail_customers', 'voyage_barge_detail_id')) {
                $table->unsignedBigInteger('voyage_barge_detail_id')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('voyage_barge_detail_customers', function (Blueprint $table) {
            if (Schema::hasColumn('voyage_barge_detail_customers', 'voyage_barge_detail_id')) {
                $table->dropColumn('voyage_barge_detail_id');
            }
        });
    }
};
