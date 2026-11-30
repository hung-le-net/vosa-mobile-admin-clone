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
            $table->enum('status_process', ['Type1', 'Type2', 'Type3'])->default('Type1')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_schedules', function (Blueprint $table) {
            $table->dropColumn('status_process');
        });
    }
};
