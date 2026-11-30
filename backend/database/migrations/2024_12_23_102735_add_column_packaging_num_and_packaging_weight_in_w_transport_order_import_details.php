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
        Schema::table('w_transport_order_import_details', function (Blueprint $table) {
            $table->integer('packaging_num')->nullable()->after('total_weight');
            $table->double('packaging_weight')->nullable()->after('packaging_num');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_transport_order_import_details', function (Blueprint $table) {
            $table->dropColumn('packaging_num');
            $table->dropColumn('packaging_weight');
        });
    }
};
