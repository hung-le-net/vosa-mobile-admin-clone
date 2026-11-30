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
            $table->json('ids_underground_warehouse')->nullable();
        });

        Schema::table('w_transport_order_export_details', function (Blueprint $table) {
            $table->json('ids_underground_warehouse')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_transport_order_import_export_details', function (Blueprint $table) {
            $table->dropColumn('ids_underground_warehouse');
        });

        Schema::table('w_transport_order_export_details', function (Blueprint $table) {
            $table->dropColumn('ids_underground_warehouse');
        });
    }
};
