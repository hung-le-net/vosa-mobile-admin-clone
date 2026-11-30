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
        Schema::table('warehouse_goods', function (Blueprint $table) {
            // add column good_quality_id
            if (!Schema::hasColumn('warehouse_goods', 'good_quality_id')) {
                $table->unsignedBigInteger('good_quality_id')->nullable();
                $table->foreign('good_quality_id')->references('id')->on('good_qualities');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('warehouse_goods', function (Blueprint $table) {
            // drop column good_quality_id
            if (Schema::hasColumn('warehouse_goods', 'good_quality_id')) {
                $table->dropForeign('warehouse_goods_good_quality_id_foreign');
                $table->dropColumn('good_quality_id');
            }
        });
    }
};
