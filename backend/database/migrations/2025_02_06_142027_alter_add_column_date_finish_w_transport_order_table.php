<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('w_transport_orders', function (Blueprint $table) {
            $table->dateTimeTz('date_finish')->nullable()->after('editing_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_transport_orders', function (Blueprint $table) {
            $table->dropColumn('date_finish');
        });
    }
};
