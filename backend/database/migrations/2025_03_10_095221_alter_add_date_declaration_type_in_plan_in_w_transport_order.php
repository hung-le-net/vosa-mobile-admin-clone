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
            $table->date('date_declaration')->nullable()->after('declaration_number');
            $table->string('type_in_plan')->nullable()->after('date_declaration');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_transport_orders', function (Blueprint $table) {
            $table->dropColumn('date_declaration');
            $table->dropColumn('type_in_plan');
        });
    }
};
