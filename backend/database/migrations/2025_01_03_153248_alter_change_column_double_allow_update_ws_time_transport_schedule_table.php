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
        Schema::table('transport_schedules', function (Blueprint $table) {
            $table->double('allow_update_ws_time', 10, 2)->default(24)->after('status_process')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_schedules', function (Blueprint $table) {
            $table->integer('allow_update_ws_time')->default(24)->after('status_process')->change();
        });
    }
};
